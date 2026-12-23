import 'mathlive';
import { convertLatexToMarkup } from 'mathlive';
import 'mathlive/static.css';
import 'mathlive/fonts.css';
import '../css/math-content.css';

// Matches: \[...\] (display), $$...$$ (display), \(...\) (inline), or safe inline $...$
const formulaPattern = /\\\[([\s\S]+?)\\\]|\$\$([\s\S]+?)\$\$|\\\(([\s\S]+?)\\\)|(?<!\\)\$(?!\$)(?!\s)((?:\\.|[^$\\\n])+?)(?<!\s)\$(?!\$)/g;
const formulaComposers = new WeakMap();

const latexCommandPattern = /\\\\(frac|dfrac|tfrac|sqrt|sin|cos|tan|cot|sec|csc|log|ln|exp|lim|sum|prod|int|infty|alpha|beta|gamma|delta|epsilon|theta|lambda|mu|pi|rho|sigma|tau|phi|omega|Delta|Theta|Lambda|Pi|Sigma|Omega|times|div|cdot|pm|leq|geq|neq|approx|rightarrow|leftarrow|Rightarrow|text|mathrm|mathbf|vec|hat|bar|left|right|binom|begin|end)\b/g;

function normalizeLatexInput(raw) {
    return String(raw ?? '')
        .replace(/\x0c(rac|orall)\b/g, '\\f$1')
        .replace(/\x08(eta|inom|egin|ar|ig)\b/g, '\\b$1')
        .replace(/\x09(imes|heta|ext|au|riangle|ilde)\b/g, '\\t$1')
        .replace(/\x0d(ight|ho|angle|ceil|floor)\b/g, '\\r$1')
        .replace(latexCommandPattern, '\\$1')
        .trim();
}

function looksLikeCurrency(inner) {
    if (/[\\^_=+\-*/{}<>]/.test(inner)) {
        return false;
    }

    return /^\d[\d,.]*\s+[a-zA-Z]{2,}/.test(inner);
}

function buildMathNode(rawFormula, displayMode) {
    const formula = normalizeLatexInput(rawFormula);
    const wrapper = document.createElement('span');

    if (!formula) {
        return wrapper;
    }

    wrapper.className = displayMode
        ? 'nets-math-formula nets-math-formula--display'
        : 'nets-math-formula';
    wrapper.setAttribute('data-math-latex', formula);

    try {
        const markup = convertLatexToMarkup(formula, {
            defaultMode: displayMode ? 'displaystyle' : 'textstyle',
        });
        wrapper.innerHTML = markup;
    } catch {
        wrapper.className = 'nets-math-error';
        wrapper.textContent = displayMode ? `$$${formula}$$` : `$${formula}$`;
    }

    return wrapper;
}

function containsMathDelimiter(value) {
    formulaPattern.lastIndex = 0;

    for (const match of value.matchAll(formulaPattern)) {
        if (match[4] !== undefined && looksLikeCurrency(match[4])) {
            continue;
        }

        return true;
    }

    return false;
}

function renderMath(element, content) {
    const value = String(content ?? '');
    const fragment = document.createDocumentFragment();
    let position = 0;
    let renderedAnyFormula = false;

    formulaPattern.lastIndex = 0;

    for (const match of value.matchAll(formulaPattern)) {
        const displayFormula = match[1] ?? match[2];
        const inlineParenFormula = match[3];
        const inlineDollarFormula = match[4];

        if (inlineDollarFormula !== undefined && looksLikeCurrency(inlineDollarFormula)) {
            continue;
        }

        const formula = displayFormula ?? inlineParenFormula ?? inlineDollarFormula ?? '';
        const index = match.index ?? 0;

        if (index > position) {
            fragment.append(document.createTextNode(value.slice(position, index)));
        }

        fragment.append(buildMathNode(formula, displayFormula !== undefined));
        renderedAnyFormula = true;
        position = index + match[0].length;
    }

    if (position < value.length) {
        fragment.append(document.createTextNode(value.slice(position)));
    }

    element.replaceChildren(fragment);
    element.dataset.mathRaw = value;
    element.dataset.mathRendered = renderedAnyFormula ? '1' : '0';
}

function renderMathContent(root = document) {
    const elements = [];

    if (root instanceof Element && root.matches('[data-math-content]')) {
        elements.push(root);
    }

    if (root.querySelectorAll) {
        elements.push(...root.querySelectorAll('[data-math-content]'));
    }

    elements.forEach((element) => {
        // Preview nodes are updated directly from their textarea value.
        if (element.hasAttribute('data-math-preview')) {
            return;
        }

        const hasRenderedMath = element.querySelector('.nets-math-formula, .nets-math-error') !== null;

        // If our rendered math markup is still intact, never re-read its stripped textContent.
        if (element.dataset.mathRendered === '1' && hasRenderedMath) {
            return;
        }

        const content = element.textContent ?? '';

        if (!hasRenderedMath && element.dataset.mathRaw === content && element.dataset.mathRendered !== undefined) {
            return;
        }

        if (containsMathDelimiter(content)) {
            renderMath(element, content);
        } else {
            element.dataset.mathRaw = content;
            element.dataset.mathRendered = '0';
        }
    });
}

function findFormulaAtCursor(value, cursorStart, cursorEnd) {
    formulaPattern.lastIndex = 0;

    for (const match of value.matchAll(formulaPattern)) {
        const start = match.index ?? 0;
        const end = start + match[0].length;
        const formula = match[1] ?? match[2] ?? match[3] ?? match[4] ?? '';

        if (match[4] !== undefined && looksLikeCurrency(match[4])) {
            continue;
        }

        if (cursorStart >= start && cursorEnd <= end && cursorStart !== cursorEnd ? true : (cursorStart >= start && cursorStart <= end)) {
            return { start, end, formula: normalizeLatexInput(formula) };
        }
    }

    return null;
}

function createEquationDialog() {
    const existingOverlay = document.querySelector('.nets-equation-overlay');
    if (existingOverlay) {
        existingOverlay.remove();
    }

    const overlay = document.createElement('div');
    overlay.className = 'nets-equation-overlay';
    overlay.hidden = true;
    overlay.innerHTML = `
        <section class="nets-equation-dialog" role="dialog" aria-modal="true" aria-labelledby="nets-equation-title" tabindex="-1">
            <h2 id="nets-equation-title">Insert an equation</h2>
            <p>Build your formula visually. Place the cursor inside an existing formula to edit it.</p>
            <math-field class="nets-equation-dialog__field"></math-field>
            <div class="nets-equation-dialog__templates">
                <span>Quick insert:</span>
                <button type="button" data-math-template="\\frac{}{}">Fraction</button>
                <button type="button" data-math-template="^{}">Power</button>
                <button type="button" data-math-template="_{}">Subscript</button>
                <button type="button" data-math-template="\\sqrt{}">Square root</button>
                <button type="button" data-math-template="\\pi">π</button>
                <button type="button" data-math-template="\\theta">θ</button>
            </div>
            <div class="nets-equation-dialog__actions">
                <button type="button" class="nets-equation-dialog__cancel">Cancel</button>
                <button type="button" class="nets-equation-dialog__insert">Insert equation</button>
            </div>
        </section>
    `;

    document.body.append(overlay);

    const field = overlay.querySelector('math-field');
    const title = overlay.querySelector('#nets-equation-title');
    const insertButton = overlay.querySelector('.nets-equation-dialog__insert');
    const cancelButton = overlay.querySelector('.nets-equation-dialog__cancel');
    let target = null;
    let selectionStart = 0;
    let selectionEnd = 0;

    field.mathVirtualKeyboardPolicy = 'manual';
    if (window.mathVirtualKeyboard) {
        window.mathVirtualKeyboard.container = document.body;
    }

    overlay.querySelectorAll('[data-math-template]').forEach((button) => {
        button.addEventListener('click', () => {
            field.focus();
            field.executeCommand(['insert', button.dataset.mathTemplate]);
        });
    });

    function closeDialog() {
        window.mathVirtualKeyboard?.hide();
        overlay.hidden = true;
        overlay.classList.remove('has-keyboard');
        target = null;
        field.value = '';
    }

    insertButton.addEventListener('click', () => {
        const formula = normalizeLatexInput(field.value);
        if (!formula || !target) {
            return;
        }

        // Standardize on single-dollar inline LaTeX to match AI generation & extraction.
        const insertion = `$${formula}$`;
        target.setRangeText(insertion, selectionStart, selectionEnd, 'end');
        target.dispatchEvent(new Event('input', { bubbles: true }));
        target.dispatchEvent(new Event('change', { bubbles: true }));
        target.focus();
        closeDialog();
    });

    cancelButton.addEventListener('click', closeDialog);
    overlay.addEventListener('click', (event) => {
        if (event.target === overlay) {
            closeDialog();
        }
    });
    overlay.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            closeDialog();
        }
    });

    return {
        open(input) {
            target = input;
            const rawStart = input.selectionStart ?? input.value.length;
            const rawEnd = input.selectionEnd ?? rawStart;
            const existingFormula = findFormulaAtCursor(input.value, rawStart, rawEnd);

            if (existingFormula) {
                selectionStart = existingFormula.start;
                selectionEnd = existingFormula.end;
                field.value = existingFormula.formula;
                title.textContent = 'Edit equation';
                insertButton.textContent = 'Update equation';
            } else {
                selectionStart = rawStart;
                selectionEnd = rawEnd;
                field.value = '';
                title.textContent = 'Insert an equation';
                insertButton.textContent = 'Insert equation';
            }

            overlay.classList.add('has-keyboard');
            overlay.hidden = false;
            requestAnimationFrame(() => {
                field.focus();
                window.mathVirtualKeyboard?.show();
            });
        },
    };
}

function attachFormulaComposer(textarea, dialog) {
    const container = textarea.closest('.fi-input-wrp') ?? textarea;
    let composer = formulaComposers.get(textarea);

    if (!composer) {
        const toolbar = document.createElement('div');
        toolbar.className = 'nets-math-toolbar';

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'nets-math-toolbar__button';
        button.textContent = 'Insert / edit equation';
        const saveSelection = () => {
            textarea.dataset.mathSelectionStart = String(textarea.selectionStart ?? textarea.value.length);
            textarea.dataset.mathSelectionEnd = String(textarea.selectionEnd ?? textarea.selectionStart ?? textarea.value.length);
        };
        button.addEventListener('mousedown', saveSelection);
        button.addEventListener('focus', saveSelection);
        button.addEventListener('click', () => {
            if (textarea.dataset.mathSelectionStart !== undefined) {
                textarea.selectionStart = Number(textarea.dataset.mathSelectionStart);
                textarea.selectionEnd = Number(textarea.dataset.mathSelectionEnd);
            }
            dialog.open(textarea);
        });

        const hint = document.createElement('span');
        hint.className = 'nets-math-toolbar__hint';
        hint.textContent = 'Use $...$ for equations, or click Insert / edit equation.';
        toolbar.append(button, hint);

        const preview = document.createElement('div');
        preview.className = 'nets-math-preview';
        preview.setAttribute('aria-live', 'polite');
        preview.innerHTML = '<span class="nets-math-preview__label">Preview</span><span data-math-content data-math-preview></span>';
        const previewContent = preview.querySelector('[data-math-content]');

        const updatePreview = () => renderMath(previewContent, textarea.value);
        textarea.addEventListener('input', updatePreview);
        textarea.addEventListener('change', updatePreview);
        updatePreview();

        composer = { toolbar, preview, updatePreview };
        formulaComposers.set(textarea, composer);
    } else if (composer.preview.querySelector('[data-math-content]')?.dataset.mathRaw !== textarea.value) {
        composer.updatePreview();
    }

    if (composer.toolbar.previousElementSibling !== container) {
        container.insertAdjacentElement('afterend', composer.toolbar);
    }

    if (composer.preview.previousElementSibling !== composer.toolbar) {
        composer.toolbar.insertAdjacentElement('afterend', composer.preview);
    }
}

function getOptionLabel(index) {
    let label = '';
    let value = index + 1;

    while (value > 0) {
        const remainder = (value - 1) % 26;
        label = String.fromCharCode(65 + remainder) + label;
        value = Math.floor((value - 1) / 26);
    }

    return label;
}

function syncOptionLabels(root = document) {
    const inputs = [...root.querySelectorAll('input[data-option-label]')];

    inputs.forEach((input, index) => {
        if (!input.value.trim()) {
            input.value = getOptionLabel(index);
            input.dispatchEvent(new Event('input', { bubbles: true }));
        }
    });
}

function initializeMathContent() {
    if (window.__netsMathInitialized) {
        window.NETSMath?.scan();
        return;
    }

    window.__netsMathInitialized = true;

    const dialog = createEquationDialog();
    const scan = (root = document) => {
        const mathInputs = [];

        if (root instanceof HTMLElement && root.hasAttribute('data-math-input')) {
            mathInputs.push(root);
        }

        root.querySelectorAll?.('[data-math-input]').forEach((element) => {
            if (element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement) {
                mathInputs.push(element);
            }
        });

        mathInputs.forEach((input) => attachFormulaComposer(input, dialog));
        syncOptionLabels(root);
        renderMathContent(root);
    };

    scan();

    let scanScheduled = false;
    const scheduleScan = () => {
        if (scanScheduled) {
            return;
        }
        scanScheduled = true;
        requestAnimationFrame(() => {
            scanScheduled = false;
            scan(document);
        });
    };

    const observer = new MutationObserver((mutations) => {
        let shouldScan = false;

        for (const mutation of mutations) {
            const target = mutation.target;

            if (target instanceof Element) {
                if (target.closest('.nets-math-formula, [data-math-preview], .nets-equation-overlay, .ML__keyboard')) {
                    continue;
                }

                if (target.matches('[data-math-content]') || target.closest('[data-math-content]')) {
                    shouldScan = true;
                    break;
                }
            }

            if (mutation.addedNodes.length > 0) {
                for (const node of mutation.addedNodes) {
                    if (node instanceof Element && node.matches('.nets-math-formula, .nets-math-toolbar, .nets-math-preview')) {
                        continue;
                    }
                    shouldScan = true;
                    break;
                }
            }
        }

        if (shouldScan) {
            scheduleScan();
        }
    });

    observer.observe(document.body, { childList: true, subtree: true, characterData: true });

    window.NETSMath = { render: renderMath, scan };
    window.dispatchEvent(new CustomEvent('nets-math-ready'));
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeMathContent, { once: true });
} else {
    initializeMathContent();
}
