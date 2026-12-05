@php
    $exportSections = [
        'overview' => 'Project overview',
        'proposal' => 'Project proposal and website concept preview',
        'planning' => 'Project brief, modules, roadmap, tests and issues',
        'handover' => 'Client handover checklist and sign-off',
        'contracts' => 'Contract records, approvals and attached source files',
        'links' => 'Project links',
        'photos' => 'Photos and references',
        'requirements' => 'Requirements checklist and notes',
        'customers' => 'Linked customers',
        'technology_stack' => 'Technology stack and versions',
        'estimates' => 'Software and other estimates',
        'schedule' => 'Project event schedule',
        'gantt' => 'Project roadmap',
        'flowcharts' => 'Flow charts and SOPs',
    ];
    $defaultExportSections = $defaultExportSections ?? array_keys($exportSections);
@endphp

<div class="modal fade" id="project-export-modal" tabindex="-1" aria-labelledby="project-export-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('projects.export', $project) }}" target="_blank">
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title h5" id="project-export-title">Export project PDF</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Select the project information to include. Task details are excluded unless you select the project roadmap.</p>
                    <div class="row g-2">
                        @foreach ($exportSections as $section => $label)
                            <div class="col-sm-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="sections[]" value="{{ $section }}" id="export-{{ $section }}"
                                        @checked(in_array($section, $defaultExportSections, true))>
                                    <label class="form-check-label" for="export-{{ $section }}">{{ $label }}</label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="alert alert-warning small mt-3 mb-0" role="note">
                        Handover and contract files are embedded in the PDF, including staff-only files. Check document visibility before sharing the export.
                    </div>
                    <fieldset class="mt-4">
                        <legend class="form-label">Flow charts to include</legend>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="flowchart_mode" value="all" id="flowcharts-all" checked>
                            <label class="form-check-label" for="flowcharts-all">All linked flow charts and SOPs</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="flowchart_mode" value="selected" id="flowcharts-selected">
                            <label class="form-check-label" for="flowcharts-selected">Only selected flow charts</label>
                        </div>
                        <label class="form-label mt-2" for="export-flowchart-ids">Choose flow charts</label>
                        <select class="form-select" name="flow_chart_ids[]" id="export-flowchart-ids" multiple size="5">
                            @foreach ($project->flowCharts as $flowChart)
                                <option value="{{ $flowChart->id }}"
                                    @selected(old('project_flowcharts_action') === 'link'
                                        && in_array((string) $flowChart->id, old('flow_chart_ids', []), true))>
                                    {{ $flowChart->title }} · {{ $flowChart->categoryLabel() }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Used only when “Only selected flow charts” is chosen. Use Ctrl or Cmd to select multiple charts.</div>
                    </fieldset>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-filetype-pdf me-2"></i>Generate PDF</button>
                </div>
            </form>
        </div>
    </div>
</div>
