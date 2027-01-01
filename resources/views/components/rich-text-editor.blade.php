@props([
    'id',
    'name',
    'label',
    'initialValue' => '',
    'placeholder' => '',
    'helpText' => 'Use the toolbar or keyboard shortcuts to format your text. Press Enter to start a new paragraph.',
    'rows' => 5,
    'maxlength' => 100000,
])

@php($sanitizedValue = app(\App\Support\RepairTicketIssueSanitizer::class)->sanitize((string) $initialValue))

<div data-rich-text-editor>
    <textarea class="form-control" id="{{ $id }}-source" name="{{ $name }}" rows="{{ $rows }}"
        maxlength="{{ $maxlength }}" data-rich-text-source>{{ $sanitizedValue }}</textarea>
    <div class="d-none" data-rich-text-enhanced>
        <div class="rich-text-toolbar border rounded-top p-2" role="toolbar" aria-label="{{ $label }} formatting">
            <div class="btn-toolbar gap-2" role="group" aria-label="Text formatting">
                <div class="btn-group btn-group-sm" role="group" aria-label="Emphasis">
                    <button class="btn btn-outline-secondary fw-bold" type="button" data-rich-command="bold"
                        data-rich-toggle aria-label="Bold" title="Bold (Ctrl/⌘+B)" aria-pressed="false">B</button>
                    <button class="btn btn-outline-secondary fst-italic" type="button" data-rich-command="italic"
                        data-rich-toggle aria-label="Italic" title="Italic (Ctrl/⌘+I)" aria-pressed="false">I</button>
                    <button class="btn btn-outline-secondary text-decoration-underline" type="button" data-rich-command="underline"
                        data-rich-toggle aria-label="Underline" title="Underline (Ctrl/⌘+U)" aria-pressed="false">U</button>
                </div>
                <div class="btn-group btn-group-sm" role="group" aria-label="Lists">
                    <button class="btn btn-outline-secondary" type="button" data-rich-command="insertUnorderedList"
                        data-rich-toggle aria-label="Bulleted list" title="Bulleted list" aria-pressed="false">
                <i class="bi bi-list-ul" aria-hidden="true"></i>
            </button>
                    <button class="btn btn-outline-secondary" type="button" data-rich-command="insertOrderedList"
                        data-rich-toggle aria-label="Numbered list" title="Numbered list" aria-pressed="false">
                <i class="bi bi-list-ol" aria-hidden="true"></i>
            </button>
                </div>
                <div class="btn-group btn-group-sm" role="group" aria-label="Other formatting">
                    <button class="btn btn-outline-secondary" type="button" data-rich-command="formatBlock" data-rich-value="blockquote"
                        aria-label="Quote" title="Quote">
                <i class="bi bi-quote" aria-hidden="true"></i>
            </button>
                    <button class="btn btn-outline-secondary" type="button" data-rich-command="removeFormat"
                        aria-label="Clear formatting" title="Clear formatting">
                <i class="bi bi-eraser" aria-hidden="true"></i>
            </button>
                </div>
                <div class="btn-group btn-group-sm ms-auto" role="group" aria-label="History">
                    <button class="btn btn-outline-secondary" type="button" data-rich-command="undo"
                        aria-label="Undo" title="Undo">
                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
            </button>
                    <button class="btn btn-outline-secondary" type="button" data-rich-command="redo"
                        aria-label="Redo" title="Redo">
                <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
            </button>
                </div>
            </div>
        </div>
        <div class="form-control rounded-top-0 rich-text-surface" id="{{ $id }}" role="textbox"
            aria-multiline="true" aria-labelledby="{{ $id }}-label" aria-describedby="{{ $id }}-help"
            contenteditable="true" spellcheck="true"
            data-rich-text-surface data-placeholder="{{ $placeholder }}"></div>
    </div>
    <div class="form-text" id="{{ $id }}-help">{{ $helpText }}</div>
</div>

@once
    @push('styles')
        <style>
            .rich-text-surface {
                min-height: 9rem;
                overflow-y: auto;
                white-space: normal;
            }

            .rich-text-surface:focus {
                border-color: var(--bs-primary);
                box-shadow: 0 0 0 .2rem rgba(var(--bs-primary-rgb), .15);
                outline: 0;
            }

            .rich-text-surface:empty::before {
                color: var(--falcon-secondary-color);
                content: attr(data-placeholder);
                pointer-events: none;
            }

            .rich-text-surface > :first-child {
                margin-top: 0;
            }

            .rich-text-surface > :last-child {
                margin-bottom: 0;
            }

            .rich-text-surface blockquote {
                border-inline-start: .25rem solid var(--falcon-border-color);
                color: var(--falcon-secondary-color);
                margin-inline-start: 0;
                padding-inline-start: 1rem;
            }

            .rich-text-toolbar {
                background-color: var(--bs-tertiary-bg);
            }
        </style>
    @endpush
    @push('scripts')
        <script>
            (() => {
                document.querySelectorAll('[data-rich-text-editor]').forEach((editor) => {
                    if (editor.dataset.initialized) {
                        return;
                    }

                    const source = editor.querySelector('[data-rich-text-source]');
                    const enhanced = editor.querySelector('[data-rich-text-enhanced]');
                    const surface = editor.querySelector('[data-rich-text-surface]');
                    const toolbar = editor.querySelector('[role="toolbar"]');

                    surface.innerHTML = source.value;
                    source.classList.add('d-none');
                    enhanced.classList.remove('d-none');
                    editor.dataset.initialized = 'true';
                    document.execCommand('defaultParagraphSeparator', false, 'p');

                    const syncSource = () => {
                        source.value = surface.innerHTML;
                        surface.dataset.empty = String(surface.innerText.trim() === '');
                        source.dispatchEvent(new Event('input', { bubbles: true }));
                    };

                    surface.addEventListener('input', syncSource);
                    document.addEventListener('selectionchange', () => {
                        const selection = document.getSelection();
                        if (!selection || !surface.contains(selection.anchorNode)) {
                            return;
                        }

                        toolbar.querySelectorAll('[data-rich-toggle]').forEach((button) => {
                            button.setAttribute('aria-pressed', String(document.queryCommandState(button.dataset.richCommand)));
                        });
                    });
                    toolbar.querySelectorAll('[data-rich-command]').forEach((button) => {
                        button.addEventListener('mousedown', (event) => event.preventDefault());
                        button.addEventListener('click', () => {
                            const command = button.dataset.richCommand;
                            const value = button.dataset.richValue || null;
                            surface.focus();
                            document.execCommand(command, false, value);
                            syncSource();
                        });
                    });

                    surface.dataset.empty = String(surface.innerText.trim() === '');
                    editor.closest('form')?.addEventListener('submit', syncSource);
                });
            })();
        </script>
    @endpush
@endonce
