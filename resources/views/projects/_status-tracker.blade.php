@php
    $projectStatusStages = collect(\App\Models\Project::PLANNING_STATUSES)
        ->except(['on_hold', 'cancelled'])
        ->all();
    $currentProjectStageIndex = array_search($project->planning_status, array_keys($projectStatusStages), true);
    $isProjectPaused = in_array($project->planning_status, ['on_hold', 'cancelled'], true);
    $projectStatusTone = match ($project->planning_status) {
        'completed' => 'success',
        'on_hold' => 'warning',
        'cancelled' => 'danger',
        default => 'primary',
    };
@endphp
@push('styles')
    <style>
        .project-status-steps {
            display: grid;
            grid-template-columns: repeat(8, minmax(0, 1fr));
            padding: 0;
        }

        .project-status-step {
            position: relative;
            display: grid;
            grid-template-rows: 2rem auto;
            justify-items: center;
            gap: .625rem;
            min-width: 0;
        }

        .project-status-step::before,
        .project-status-step::after {
            position: absolute;
            z-index: 0;
            top: .9375rem;
            height: 2px;
            content: "";
            background: var(--falcon-border-color, var(--bs-border-color));
        }

        .project-status-step::before {
            left: 0;
            width: 50%;
        }

        .project-status-step::after {
            right: 0;
            width: 50%;
        }

        .project-status-step:first-child::before,
        .project-status-step:last-child::after {
            display: none;
        }

        .project-status-step.is-complete::after,
        .project-status-step.is-current::before {
            background: var(--bs-success);
        }

        .project-status-indicator {
            z-index: 1;
            display: grid;
            width: 2rem;
            height: 2rem;
            place-items: center;
            border: 2px solid var(--falcon-border-color, var(--bs-border-color));
            border-radius: 50%;
            background: var(--falcon-card-bg, var(--bs-body-bg));
            color: var(--bs-secondary-color);
            font-size: .75rem;
            font-weight: 700;
        }

        .project-status-step.is-complete .project-status-indicator {
            border-color: var(--bs-success);
            background: var(--bs-success);
            color: var(--bs-white);
        }

        .project-status-step.is-current .project-status-indicator {
            border-color: var(--bs-primary);
            background: var(--bs-primary);
            color: var(--bs-white);
            box-shadow: 0 0 0 .25rem var(--bs-primary-bg-subtle);
        }

        .project-status-label {
            max-width: 10rem;
            color: var(--bs-secondary-color);
            font-size: .8125rem;
            line-height: 1.35;
            text-align: center;
            overflow-wrap: anywhere;
        }

        .project-status-step.is-complete .project-status-label {
            color: var(--bs-success-text-emphasis, var(--bs-success));
        }

        .project-status-step.is-current .project-status-label {
            color: var(--bs-primary-text-emphasis, var(--bs-primary));
            font-weight: 600;
        }

        @media (max-width: 767.98px) {
            .project-status-steps {
                grid-template-columns: minmax(0, 1fr);
                gap: 0;
            }

            .project-status-step {
                grid-template-columns: 2.5rem minmax(0, 1fr);
                grid-template-rows: minmax(3.25rem, auto);
                justify-items: stretch;
                align-items: center;
                gap: 0 .75rem;
            }

            .project-status-step::before,
            .project-status-step::after {
                right: auto;
                left: .9375rem;
                width: 2px;
                height: auto;
            }

            .project-status-step::before {
                top: 0;
                bottom: 50%;
            }

            .project-status-step::after {
                top: 50%;
                bottom: 0;
            }

            .project-status-step:first-child::before,
            .project-status-step:last-child::after {
                display: none;
            }

            .project-status-indicator {
                grid-column: 1;
                grid-row: 1;
                justify-self: center;
            }

            .project-status-label {
                grid-column: 2;
                grid-row: 1;
                max-width: none;
                padding: .5rem 0;
                text-align: left;
            }
        }
    </style>
@endpush
<section class="card mb-4" aria-labelledby="project-status-tracker-heading">
    <div class="card-header bg-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h2 class="h5 mb-1" id="project-status-tracker-heading">Project progress</h2>
            <p class="small text-body-secondary mb-0">Follow the project from approval through delivery.</p>
        </div>
        <div class="text-sm-end">
            @if ($currentProjectStageIndex !== false)
                <div class="small text-body-secondary mb-1">Stage {{ $currentProjectStageIndex + 1 }} of {{ count($projectStatusStages) }}</div>
            @else
                <div class="small text-body-secondary mb-1">{{ $isProjectPaused ? 'Progress paused' : 'Stage unavailable' }}</div>
            @endif
            <span class="badge text-bg-{{ $projectStatusTone }}">{{ $project->planning_status_label }}</span>
        </div>
    </div>
    <div class="card-body">
        @if ($isProjectPaused)
            <div class="alert {{ $project->planning_status === 'cancelled' ? 'alert-danger' : 'alert-warning' }} mb-4" role="status">
                {{ $project->planning_status === 'cancelled' ? 'This project has been cancelled.' : 'This project is on hold. Its delivery stage can be updated when work resumes.' }}
            </div>
        @endif
        <ol class="project-status-steps list-unstyled mb-0" aria-label="Project delivery stages">
            @foreach ($projectStatusStages as $status => $label)
                @php
                    $isCurrentProjectStage = $currentProjectStageIndex === $loop->index;
                    $isCompleteProjectStage = $currentProjectStageIndex !== false && $currentProjectStageIndex > $loop->index;
                @endphp
                <li class="project-status-step {{ $isCurrentProjectStage ? 'is-current' : '' }} {{ $isCompleteProjectStage ? 'is-complete' : '' }}"
                    @if ($isCurrentProjectStage) aria-current="step" @endif>
                    <span class="project-status-indicator" aria-hidden="true">
                        @if ($isCompleteProjectStage)
                            <i class="bi bi-check-lg"></i>
                        @else
                            {{ $loop->index + 1 }}
                        @endif
                    </span>
                    <span class="project-status-label">{{ $label }}</span>
                </li>
            @endforeach
        </ol>
    </div>
</section>
