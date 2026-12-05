<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use App\Models\Project;
use App\Support\FlowChartPngRenderer;
use App\Support\PdfAttachmentImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Mpdf\Mpdf;

class ProjectExportController extends Controller
{
    private const SECTIONS = [
        'overview',
        'proposal',
        'planning',
        'handover',
        'contracts',
        'links',
        'requirements',
        'customers',
        'technology_stack',
        'estimates',
        'schedule',
        'gantt',
        'flowcharts',
        'photos',
    ];

    public function export(
        Request $request,
        Project $project,
        FlowChartPngRenderer $flowChartRenderer,
        PdfAttachmentImage $attachmentImage,
    ) {
        $data = $request->validate([
            'sections' => ['required', 'array', 'min:1'],
            'sections.*' => ['required', 'string', Rule::in(self::SECTIONS)],
            'flow_chart_ids' => ['nullable', 'array'],
            'flow_chart_ids.*' => ['required', 'integer', 'distinct'],
            'flowchart_mode' => ['required', Rule::in(['all', 'selected'])],
        ]);
        $sections = array_values(array_unique($data['sections']));
        $reportTitle = in_array('planning', $sections, true)
            && (in_array('handover', $sections, true) || in_array('contracts', $sections, true))
                ? 'Project Planning & Delivery Report'
                : 'Project Report';
        $flowChartIds = $data['flow_chart_ids'] ?? [];
        $flowCharts = collect();

        if (in_array('flowcharts', $sections, true)) {
            if ($data['flowchart_mode'] === 'all') {
                $flowCharts = $project->flowCharts()->orderBy('title')->get();
            } else {
                if ($flowChartIds === []) {
                    throw ValidationException::withMessages([
                        'flow_chart_ids' => 'Select at least one linked flowchart or choose to export all of them.',
                    ]);
                }

                $flowCharts = $project->flowCharts()
                    ->whereIn('flow_charts.id', $flowChartIds)
                    ->orderBy('title')
                    ->get();

                if ($flowCharts->count() !== count($flowChartIds)) {
                    throw ValidationException::withMessages([
                        'flow_chart_ids' => 'Choose only flowcharts linked to this project.',
                    ]);
                }
            }
        }

        $project->load([
            ...(in_array('requirements', $sections, true) ? ['requirements'] : []),
            ...(in_array('proposal', $sections, true) ? [
                'modules.features',
                'requirements',
            ] : []),
            ...(in_array('planning', $sections, true) ? [
                'modules.features',
                'requirements' => fn ($query) => $query->with('module')->withCount('tasks'),
                'milestones.dependency',
                'qualityItems.requirement',
            ] : []),
            ...(in_array('handover', $sections, true) ? [
                'checklists.items',
                'approvals' => fn ($query) => $query->with('respondedBy')->orderBy('id'),
            ] : []),
            ...((in_array('handover', $sections, true) || in_array('contracts', $sections, true)) ? [
                'projectDocuments' => fn ($query) => $query
                    ->whereIn('category', array_values(array_filter([
                        in_array('handover', $sections, true) ? 'handover' : null,
                        in_array('contracts', $sections, true) ? 'contract' : null,
                    ])))
                    ->orderBy('category')
                    ->orderBy('title'),
                'approvals' => fn ($query) => $query->with('respondedBy')->orderBy('id'),
            ] : []),
            ...(in_array('links', $sections, true) ? ['links' => fn ($query) => $query->orderBy('label')] : []),
            ...(in_array('customers', $sections, true) ? ['customers', 'customerAccount'] : []),
            ...(in_array('technology_stack', $sections, true) ? ['technologyStack' => fn ($query) => $query->orderBy('name')] : []),
            ...(in_array('estimates', $sections, true) ? ['estimateItems' => fn ($query) => $query->orderBy('category')->orderBy('description')] : []),
            ...(in_array('schedule', $sections, true) ? ['events' => fn ($query) => $query->orderBy('starts_at')] : []),
            ...(in_array('gantt', $sections, true) ? [
                'tasks' => fn ($query) => $query->whereNull('parent_task_id')->with('subtasks'),
            ] : []),
            ...(in_array('photos', $sections, true) ? ['attachments'] : []),
        ]);
        foreach ($flowCharts as $flowChart) {
            $flowChart->makeVisible('steps');
        }
        $flowChartImages = $flowCharts->mapWithKeys(fn ($flowChart): array => [
            $flowChart->id => $flowChartRenderer->render($flowChart),
        ]);
        $projectPhotos = in_array('photos', $sections, true)
            ? $project->attachments->map(fn ($attachment): array => $attachmentImage->make($attachment))
            : collect();

        $handoverDocuments = in_array('handover', $sections, true)
            ? $project->projectDocuments->where('category', 'handover')->values()
            : collect();
        $contractDocuments = in_array('contracts', $sections, true)
            ? $project->projectDocuments->where('category', 'contract')->values()
            : collect();
        $companyProfile = CompanyProfile::current();
        $exportDocuments = $handoverDocuments->concat($contractDocuments);
        $contractSizeLimit = 50 * 1024 * 1024;
        if ($exportDocuments->sum('size') > $contractSizeLimit) {
            throw ValidationException::withMessages([
                'sections' => 'Handover and contract attachments exceed the 50 MB export limit. Export fewer files or omit one of these sections.',
            ]);
        }
        $associatedDocuments = $exportDocuments->map(function ($document): array {
            abort_unless(
                Storage::disk('local')->exists($document->path),
                404,
                'A contract attachment is missing from project storage.',
            );

            $filename = trim(str_replace(['/', '\\'], '-', $document->original_name));
            if ($filename === '') {
                $filename = Str::slug($document->title).'.'.pathinfo($document->path, PATHINFO_EXTENSION);
            }

            return [
                'path' => Storage::disk('local')->path($document->path),
                'name' => $filename,
                'mime' => $document->mime_type,
                'description' => $document->title.($document->visible_to_customer ? ' (shared with client)' : ' (staff only)'),
                'AFRelationship' => 'Supplement',
            ];
        })->all();

        $tempDirectory = storage_path('app/mpdf-tmp');
        File::ensureDirectoryExists($tempDirectory);
        $mpdf = new Mpdf([
            'tempDir' => $tempDirectory,
            'margin_top' => 20,
            'margin_bottom' => 24,
            'margin_header' => 7,
            'margin_footer' => 7,
        ]);
        if ($associatedDocuments !== []) {
            $mpdf->SetAssociatedFiles($associatedDocuments);
        }
        $mpdf->AliasNbPages();
        $mpdf->SetTitle($reportTitle.' - '.$project->name);
        $mpdf->SetHTMLHeader(
            '<div style="border-bottom:1px solid #cbd5df;color:#657789;font-size:8pt;padding-bottom:4pt;">'
                .'<span>'.e($project->name).'</span>'
                .'<span style="float:right;">'.e(strtoupper($reportTitle)).'</span>'
                .'</div>'
        );
        $mpdf->SetHTMLFooter(view('projects._pdf-footer', compact('companyProfile'))->render());
        $mpdf->WriteHTML(view('projects.pdf', compact(
            'project',
            'sections',
            'reportTitle',
            'flowCharts',
            'flowChartImages',
            'projectPhotos',
            'handoverDocuments',
            'contractDocuments',
        ))->render());
        $filename = Str::slug($project->name).'-project-details.pdf';

        return response($mpdf->Output($filename, 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="'.$filename.'"');
    }
}
