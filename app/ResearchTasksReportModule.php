<?php

declare(strict_types=1);

/**
 * Research Tasks Report module class.
 */

namespace vendor\WebtreesModules\mitalteli\ResearchTasksReportNamespace;          

use vendor\WebtreesModules\mitalteli\ResearchTasksReportNamespace\Http\RequestHandlers\MitalteliReportGenerate_2_0;
use vendor\WebtreesModules\mitalteli\ResearchTasksReportNamespace\Http\RequestHandlers\MitalteliReportGenerate_2_1;
use vendor\WebtreesModules\mitalteli\ResearchTasksReportNamespace\Http\RequestHandlers\MitalteliReportGenerate_2_2;
use vendor\WebtreesModules\mitalteli\ResearchTasksReportNamespace\Http\RequestHandlers\MitalteliReportGenerate_2_3;
use vendor\WebtreesModules\mitalteli\ResearchTasksReportNamespace\Http\RequestHandlers\MitalteliReportSetup_2_3;
use vendor\WebtreesModules\mitalteli\ResearchTasksReportNamespace\Http\RequestHandlers\MitalteliReportSetupPage_Legacy;
use Fisharebest\Webtrees\Http\RequestHandlers\ReportSetupPage;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Http\RequestHandlers\ReportGenerate;
use Fisharebest\Webtrees\Http\Controllers\ReportGenerate as CoreReportGenerateController_2_3;
use Fisharebest\Webtrees\Http\Controllers\ReportSetup as CoreReportSetupController_2_3;

use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\FlashMessages;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Module\AbstractModule;
use Fisharebest\Webtrees\Module\ModuleConfigInterface;
use Fisharebest\Webtrees\Module\ModuleConfigTrait;
use Fisharebest\Webtrees\Module\ModuleCustomInterface;
use Fisharebest\Webtrees\Module\ModuleCustomTrait;
use Fisharebest\Webtrees\Module\ModuleReportInterface;
use Fisharebest\Webtrees\Module\ModuleReportTrait;
use Fisharebest\Webtrees\Module\ModuleGlobalInterface;
use Fisharebest\Webtrees\View;
use Fisharebest\Webtrees\Webtrees;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;
use Fisharebest\Webtrees\Services\ModuleService;


class ResearchTasksReportModule extends AbstractModule implements ModuleCustomInterface, ModuleReportInterface, ModuleGlobalInterface, ModuleConfigInterface {
    use ModuleConfigTrait;
    use ModuleCustomTrait;
    use ModuleReportTrait;
    public ModuleService $module_service;

    public const CUSTOM_AUTHOR = 'elysch';
    public const CUSTOM_VERSION = '3.4.8';
    public const GITHUB_REPO = 'webtrees-mitalteli-report-researchtasks';
    public const AUTHOR_WEBSITE = 'https://github.com/elysch/webtrees-mitalteli-report-researchtasks/';
    public const CUSTOM_SUPPORT_URL = self::AUTHOR_WEBSITE . 'issues';

    /** Sorts the module next to the author's other modules in the module list.
     * The report title is the name of the module. Every place that translates it (title(), the report XML
     * files, the parameters page, the report header...) gets the sorting prefix from here, in every language
     * (also when the language has no translation of it and the English text is used). */
    public const TITLE_PREFIX_SYMBOL = "\u{26EE}"; # ⛮
    public const TITLE_PREFIX = self::TITLE_PREFIX_SYMBOL . " "; # ⛮

    /** The PDF font bundled with webtrees (DejaVu Sans) has no glyph for U+26EE (GEAR WITHOUT HUB): it is drawn as an
     * empty box. In PDF output only, it is replaced by U+2699 (GEAR), which DejaVu Sans does have. HTML is not affected. */
    private const PDF_TITLE_SYMBOL_SUBSTITUTE = ["\u{26EE}" => "\u{2699}"];

    /** Text safe to be drawn with the PDF font bundled with webtrees (see PDF_TITLE_SYMBOL_SUBSTITUTE). */
    public static function pdfSafeText(string $text): string
    {
        return $text === '' ? $text : strtr($text, self::PDF_TITLE_SYMBOL_SUBSTITUTE);
    }

    /* The report title must be exactly the same as in resources/report.xml and resources/report-2.3.xml in two places each, at least*/
    public const REPORT_TITLE = 'Research tasks report';

    /**
     * Name of the module as shown to the user (TITLE_PREFIX + translated report title).
     *
     * The prefix is injected by customTranslations(), so this is the same text that the XML files get from
     * I18N::translate('Research tasks report').
     */
    public static function displayTitle(): string
    {
        return I18N::translate(self::REPORT_TITLE);
    }
    
    /**
     *
     * @param ModuleService $module_service
     */
    public function __construct(ModuleService $module_service)
    {
        $this->module_service = $module_service;
    }

    public function boot(): void
    {
        // Views of the administration page (default values).
        View::registerNamespace($this->name(), $this->resourcesFolder() . 'views/');

        if (version_compare(Webtrees::VERSION, '2.3.0-dev', '>=')) {
            // The report PARAMETERS page (before generating the report) uses a
            // different controller/parser than generation -- both have to be
            // intercepted.
            Registry::container()->bind(
                CoreReportSetupController_2_3::class,
                MitalteliReportSetup_2_3::class
            );
            Registry::container()->bind(
                CoreReportGenerateController_2_3::class,
                MitalteliReportGenerate_2_3::class
            );
        } elseif (version_compare(Webtrees::VERSION, '2.2.0', '>=')) {
            Registry::container()->set(ReportGenerate::class, new MitalteliReportGenerate_2_2($this->module_service));
            Registry::container()->set(ReportSetupPage::class, new MitalteliReportSetupPage_Legacy(self::getClass(ReportSetupPage::class)));
        } elseif (version_compare(Webtrees::VERSION, '2.1.0', '>=')) {
            app()->instance(ReportGenerate::class, new MitalteliReportGenerate_2_1($this->module_service));
            app()->instance(ReportSetupPage::class, new MitalteliReportSetupPage_Legacy(self::getClass(ReportSetupPage::class)));
        } else {
            app()->instance(ReportGenerate::class, new MitalteliReportGenerate_2_0($this->module_service));
            app()->instance(ReportSetupPage::class, new MitalteliReportSetupPage_Legacy(self::getClass(ReportSetupPage::class)));
        }
    }

    public static function isReportTitle(string $title): bool
    {
        return str_contains($title, self::REPORT_TITLE)
            || str_contains($title, I18N::translate(self::REPORT_TITLE));
    }

    /**
     * Get the directory name of this module.
     *
     * @return string
     */
    public static function getCoreWebtreesCustomizationDirectory(): string
    {
        # __DIR__ returns the directory of this file, which is like /path/to/webtrees/modules_v4/mitalteli-report-researchtasks/app
        $real_dir = realpath(__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR);
        if ($real_dir === false) {
            throw new \RuntimeException('Could not resolve the parent directory of ' . __DIR__);
        }

        return basename($real_dir);
    }

    /**
     * @return string
     */
    /**
     * Administration page: default values for a fresh opening of the report parameters page.
     * Only administrators (the "Admin" action name is also protected by the webtrees router).
     *
     * @param ServerRequestInterface|null $request Not used (the signature differs between webtrees versions)
     */
    public function getAdminAction(?ServerRequestInterface $request = null): ResponseInterface
    {
        if (!Auth::isAdmin()) {
            throw self::accessDeniedException();
        }

        $this->layout = 'layouts/administration';

        return $this->viewResponse($this->name() . '::admin', [
            'title'      => self::displayTitle() . ' — ' . I18N::translate('Default values'),
            'action_url' => $this->getConfigLink(),
            'control_panel_url' => $this->controlPanelUrl(),
            'fields'     => MitalteliReportDefaults::fields(),
            'values'     => MitalteliReportDefaults::forForm($this->getPreference(MitalteliReportDefaults::PREFERENCE)),
        ]);
    }

    /**
     * URL of the webtrees control panel for the breadcrumb ("" when it cannot be resolved).
     * The route name differs between webtrees versions: every known name is tried, then the address is derived.
     */
    private function controlPanelUrl(): string
    {
        foreach ([\Fisharebest\Webtrees\Http\RequestHandlers\ControlPanel::class, 'admin-control-panel'] as $route_name) {
            try {
                return \route($route_name);
            } catch (Throwable $exception) {
                // Try the next name.
            }
        }

        // Route names changed again in webtrees 2.3: build the URL from this page's own address,
        // replacing ".../module/<name>/Admin" by ".../admin" (also valid with "index.php?route=" URLs).
        $config_link = $this->getConfigLink();
        $suffix      = '/module/' . $this->name() . '/Admin';
        $position    = strrpos($config_link, $suffix);

        if ($position !== false) {
            return substr($config_link, 0, $position) . '/admin' . substr($config_link, $position + strlen($suffix));
        }

        return '';
    }

    /**
     * Saves (or resets) the default values. CSRF is checked by the webtrees middleware for every POST.
     */
    public function postAdminAction(ServerRequestInterface $request): ResponseInterface
    {
        if (!Auth::isAdmin()) {
            throw self::accessDeniedException();
        }

        $params = (array) $request->getParsedBody();

        if (isset($params['reset'])) {
            $this->setPreference(MitalteliReportDefaults::PREFERENCE, '');
        } else {
            $values = MitalteliReportDefaults::normalize(is_array($params['d'] ?? null) ? $params['d'] : []);
            $this->setPreference(MitalteliReportDefaults::PREFERENCE, MitalteliReportDefaults::encode($values));
        }

        FlashMessages::addMessage(I18N::translate('The preferences for the module “%s” have been updated.', $this->title()), 'success');

        $url = $this->getConfigLink();

        // A plain PSR-7 redirect: ResponseFactory::redirect() takes a route NAME in webtrees 2.1
        // but a URL in 2.2+, so it is only used when the PSR-7 library is not available.
        if (class_exists(\Nyholm\Psr7\Response::class)) {
            return new \Nyholm\Psr7\Response(302, ['Location' => $url]);
        }

        return Registry::responseFactory()->redirect($url);
    }

    public function title(): string
    {
        /* I18N: Name of a module/report */
        return self::displayTitle();
    }

    /**
     * Where does this module store its resources
     *
     * @return string
     */
    public function resourcesFolder(): string
    {
        return __DIR__ . '/../resources/';
    }

    /**
     * A sentence describing what this module does.
     *
     * @return string
     */
    public function description(): string
    {
        /* I18N: Description of the “Research tasks report” module */
        return I18N::translate('A research tasks Report with filters and other options.');
    }

    /**
     * {@inheritDoc}
     * @see \Fisharebest\Webtrees\Module\ModuleCustomInterface::customModuleAuthorName()
     */
    public function customModuleAuthorName(): string
    {
        return self::CUSTOM_AUTHOR;
    }

    /**
     * {@inheritDoc}
     * @see \Fisharebest\Webtrees\Module\ModuleCustomInterface::customModuleVersion()
     */
    public function customModuleVersion(): string
    {
        return self::CUSTOM_VERSION;
    }

    /**
     * A URL that will provide the latest stable version of this module.
     *
     * @return string
     */
    public function customModuleLatestVersionUrl(): string
    {
        return 'https://raw.githubusercontent.com/' . self::CUSTOM_AUTHOR . '/' . self::GITHUB_REPO . '/main/latest-version.txt';
    }

     /**
     * {@inheritDoc}
     * @see \Fisharebest\Webtrees\Module\ModuleCustomInterface::customModuleSupportUrl()
     */
    public function customModuleSupportUrl(): string
    {
        return self::AUTHOR_WEBSITE;
    }

    /**
     * Name of the XML report file, relative to the resources folder.
     *
     * @return string
     */
    public function xmlFilename(): string
    {
        if (version_compare(Webtrees::VERSION, '2.3.0-dev', '>=')) {
            return 'report-2.3.xml';
        }
             
        return 'report.xml';
    }

    /**
     * Raw content, to be added at the end of the <head> element.
     * Typically, this will be <link> and <meta> elements.
     *
     * @return string
     */
    public function headContent(): string
    {
        return '';
    }

    /**
     * Raw content, to be added at the end of the <body> element.
     * Typically, this will be <script> elements.
     *
     * https://getbootstrap.com/docs/5.2/components/tooltips/#enable-tooltips
     *
     * @return string
     */
    public function bodyContent(): string
    {
        // Only acts on the report setup form: every lookup is by input NAME, so it does nothing
        // (and throws nothing) on any other webtrees page where this script is also injected.
        $messages = json_encode([
            // Shown next to "Show all individuals" / "Show all families", depending on their state
            'indiChecked'   => I18N::translate('To select a specific individual, uncheck this option.'),
            'indiUnchecked' => I18N::translate('Select an individual below. To show all individuals instead, check this option.'),
            'famChecked'    => I18N::translate('To select a specific family, uncheck this option.'),
            'famUnchecked'  => I18N::translate('Select a family below. To show all families instead, check this option.'),
            // Checkbox added next to the "view" / "download" buttons
            'newTab'        => I18N::translate('Open the report in a new tab'),
            // Link to the administration page (shown to administrators only)
            'configure'     => I18N::translate('Configure the default values'),
        ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        // The selected options are kept in sessionStorage and restored when the parameters page
        // is reloaded or reached again through the browser history (all supported webtrees versions).
        // Defaults chosen by the administrator for a fresh opening ({} when none were saved).
        $defaults = json_encode(
            (object) MitalteliReportDefaults::load((string) $this->getPreference(MitalteliReportDefaults::PREFERENCE)),
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );

        // Link to the administration page, only for administrators ("" for everybody else).
        $admin_url = Auth::isAdmin() ? $this->getConfigLink() : '';
        $admin_url = json_encode($admin_url, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return "\n" . strtr(<<<'JS'
            <script type="text/javascript">
            (function () {
                // Translated help texts (injected by PHP).
                var messages = __MIT_MESSAGES__;

                // Administrator's defaults for a fresh opening (see MitalteliReportDefaults).
                var adminDefaults    = __MIT_DEFAULTS__;
                var hasAdminDefaults = Object.keys(adminDefaults).length > 0;
                // URL of the administration page; empty unless the visitor is an administrator.
                var adminUrl         = __MIT_ADMIN_URL__;
                // true when the first-load "preselected record" logic must not run (see init()).
                var skipAutoSwitch   = false;

                // One saved state per parameters page (path + query string = report, tree and xref).
                var STATE_KEY   = 'mitalteli-researchtasks-form:' + window.location.pathname + window.location.search;
                var NEWTAB_KEY  = 'mitalteli-researchtasks-newtab';

                // [checkbox name, name of the control that the checkbox hides]
                var pairs = [
                    ['vars[showAllIndividuals]', 'vars[pid]'],
                    ['vars[showAllFamilies]',    'vars[fid]']
                ];

                function findAncestor(el, sel) {
                    while ((el = el.parentElement) && !el.matches(sel)) {}
                    return el;
                }

                // Checked => hide the row AND drop "required" from its controls: webtrees marks the
                // individual/family selectors as required, and a hidden empty required field
                // would silently block submitting the form.
                // Help text under a checkbox, telling the user how to pick a specific record.
                function updateHint(checkbox) {
                    var key = checkbox.name === 'vars[showAllIndividuals]' ? 'indi' : 'fam';
                    var hint = checkbox.parentElement.querySelector('.mit-hint');
                    if (!hint) {
                        hint = document.createElement('div');
                        hint.className = 'form-text mit-hint';
                        checkbox.parentElement.appendChild(hint);
                    }
                    hint.textContent = messages[key + (checkbox.checked ? 'Checked' : 'Unchecked')];
                }

                function apply(checkbox, row) {
                    updateHint(checkbox);
                    var hide = checkbox.checked;
                    row.style.display = hide ? 'none' : '';
                    row.querySelectorAll('select, input, textarea').forEach(function (c) {
                        if (c.dataset.mitRequired === undefined) {
                            c.dataset.mitRequired = c.required ? '1' : '0';
                        }
                        c.required = hide ? false : (c.dataset.mitRequired === '1');
                    });
                }

                // Current elements for one [checkbox, control] pair (looked up each time, so it
                // always reflects the live DOM), or null if the pair is not on this page.
                function getItem(pair) {
                    var checkbox = document.getElementsByName(pair[0])[0];
                    var control  = document.getElementsByName(pair[1])[0];
                    if (!checkbox || !control) { return null; }
                    var row = findAncestor(control, '.row');
                    if (!row) { return null; }
                    return { checkbox: checkbox, control: control, row: row };
                }

                // Selecting one specific individual switches the family side to "all families",
                // and selecting one specific family switches the individual side to "all
                // individuals". [chosen pair, pair that must fall back to "show all"]
                // Setting .checked from code fires no event, so apply() is called explicitly.
                function switchSides(chosenPair, otherPair) {
                    var chosen = getItem(chosenPair);
                    var other  = getItem(otherPair);
                    if (!chosen || !other || chosen.control.value === '') { return; }
                    chosen.checkbox.checked = false;
                    other.checkbox.checked  = true;
                    apply(chosen.checkbox, chosen.row);
                    apply(other.checkbox, other.row);
                }

                // ---- Form state (kept across reloads and history navigation) -----------------

                function getForm() {
                    var probe = document.getElementsByName(pairs[0][0])[0];
                    return probe ? probe.closest('form') : null;
                }

                // True when the page is shown again (browser reload or back/forward). A fresh open
                // (menu, link) is a plain "navigate" and keeps the defaults and the preselected record.
                function isRestorableNavigation() {
                    try {
                        var nav = window.performance && performance.getEntriesByType
                            ? performance.getEntriesByType('navigation')[0] : null;
                        if (nav) { return nav.type === 'back_forward' || nav.type === 'reload'; }
                        return !!(window.performance && performance.navigation
                            && (performance.navigation.type === 1 || performance.navigation.type === 2));
                    } catch (e) { return false; }
                }

                function saveState(form) {
                    try {
                        var state = {};
                        Array.prototype.forEach.call(form.elements, function (el) {
                            if (!el.name || el.type === 'hidden' || el.type === 'submit' || el.type === 'button') { return; }
                            if (el.type === 'checkbox') {
                                state[el.name] = { checked: el.checked };
                            } else if (el.type === 'radio') {
                                if (el.checked) { state[el.name] = { value: el.value }; }
                            } else if (el.tagName === 'SELECT') {
                                var opt = el.options[el.selectedIndex];
                                state[el.name] = { value: el.value, text: opt ? opt.text : '' };
                            } else {
                                state[el.name] = { value: el.value };
                            }
                        });
                        window.sessionStorage.setItem(STATE_KEY, JSON.stringify(state));
                    } catch (e) { /* storage unavailable: nothing is remembered */ }
                }

                // Tell the select widget (Tom Select in 2.2+, select2 in 2.0/2.1) about the restored
                // value, in case it was already built. Silent: no change event is fired.
                function refreshSelectWidget(el, saved) {
                    try {
                        if (el.tomselect) {
                            if (saved.value !== '') { el.tomselect.addOption({ value: saved.value, text: saved.text }); }
                            el.tomselect.setValue(saved.value, true);
                        } else if (window.jQuery && window.jQuery(el).data('select2')) {
                            window.jQuery(el).trigger('change.select2');
                        }
                    } catch (e) { /* the plain <select> value is already set */ }
                }

                // Set one control (by its name) from a default value: "1"/"0" for checkboxes.
                function setField(name, value) {
                    Array.prototype.forEach.call(document.getElementsByName(name), function (el) {
                        if (el.type === 'checkbox') {
                            el.checked = (value === '1');
                        } else if (el.type === 'radio') {
                            el.checked = (el.value === value);
                        } else if (el.tagName === 'SELECT') {
                            var known = Array.prototype.some.call(el.options, function (o) { return o.value === value; });
                            if (known) { el.value = value; }
                        } else {
                            el.value = value;
                        }
                    });
                }

                function applyAdminDefaults() {
                    Object.keys(adminDefaults).forEach(function (key) {
                        if (key === 'newTab') { return; } // handled by addNewTabOption()
                        setField(key === 'format' ? 'format' : 'vars[' + key + ']', adminDefaults[key]);
                    });
                }

                // Returns true when a saved state was found and applied.
                function restoreState(form) {
                    var state;
                    try { state = JSON.parse(window.sessionStorage.getItem(STATE_KEY) || 'null'); } catch (e) { return false; }
                    if (!state) { return false; }
                    var checkboxes = [];
                    Array.prototype.forEach.call(form.elements, function (el) {
                        var saved = state[el.name];
                        if (!saved || !el.name || el.type === 'hidden' || el.type === 'submit' || el.type === 'button') { return; }
                        if (el.type === 'checkbox') {
                            checkboxes.push([el, saved.checked]);
                        } else if (el.type === 'radio') {
                            el.checked = (el.value === saved.value);
                        } else if (el.tagName === 'SELECT') {
                            // Individual/family selectors only hold their current option: recreate it.
                            var found = Array.prototype.some.call(el.options, function (o) { return o.value === saved.value; });
                            if (!found && saved.value !== '') {
                                el.add(new Option(saved.text, saved.value, true, true));
                            }
                            el.value = saved.value;
                            refreshSelectWidget(el, saved);
                        } else {
                            el.value = saved.value;
                        }
                    });
                    // Checkboxes last: init() then hides/shows the matching selector rows from them.
                    checkboxes.forEach(function (c) { c[0].checked = c[1]; });
                    return true;
                }

                // ---- "Open the report in a new tab" ------------------------------------------

                function addNewTabOption(form) {
                    if (form.dataset.mitNewTab) { return; }
                    form.dataset.mitNewTab = '1';

                    var buttons = form.querySelector('button[type="submit"][name="destination"]');
                    if (!buttons) { return; }

                    var wrap = document.createElement('div');
                    wrap.className = 'form-check mb-2';
                    var box = document.createElement('input');
                    box.type = 'checkbox';
                    box.className = 'form-check-input';
                    box.id = 'mit-new-tab';
                    // The visitor's own choice wins; otherwise the administrator's default.
                    box.checked = (adminDefaults.newTab === '1');
                    try {
                        var storedNewTab = window.localStorage.getItem(NEWTAB_KEY);
                        if (storedNewTab !== null) { box.checked = (storedNewTab === '1'); }
                    } catch (e) {}
                    var label = document.createElement('label');
                    label.className = 'form-check-label';
                    label.htmlFor = 'mit-new-tab';
                    label.textContent = messages.newTab;
                    wrap.appendChild(box);
                    wrap.appendChild(label);
                    buttons.parentElement.insertBefore(wrap, buttons.parentElement.firstChild);

                    // Shortcut for administrators to the default values page.
                    if (adminUrl) {
                        var adminWrap = document.createElement('div');
                        adminWrap.className = 'mb-2 small';
                        var adminLink = document.createElement('a');
                        adminLink.href = adminUrl;
                        adminLink.textContent = messages.configure;
                        adminWrap.appendChild(adminLink);
                        buttons.parentElement.insertBefore(adminWrap, wrap.nextSibling);
                    }

                    box.addEventListener('change', function () {
                        try { window.localStorage.setItem(NEWTAB_KEY, box.checked ? '1' : '0'); } catch (e) {}
                    });

                    form.addEventListener('submit', function (event) {
                        // A download needs no tab; only "view" opens the report in a new one.
                        var submitter = event.submitter;
                        var download  = submitter && submitter.name === 'destination' && submitter.value === 'download';
                        if (box.checked && !download) {
                            form.target = '_blank';
                        } else {
                            form.removeAttribute('target');
                        }
                    });
                }

                function initForm() {
                    var form = getForm();
                    if (!form || form.dataset.mitFormInit) { return; }
                    form.dataset.mitFormInit = '1';

                    addNewTabOption(form);

                    // Saved when the form is sent and whenever the page is left (reload included), so
                    // options changed but not yet submitted survive a reload too.
                    form.addEventListener('submit', function () { saveState(form); });
                    window.addEventListener('pagehide', function () { saveState(form); });
                    var restored = isRestorableNavigation() && restoreState(form);
                    if (restored) {
                        // Keep exactly what the visitor had: no automatic show-all switching.
                        skipAutoSwitch = true;
                    } else if (hasAdminDefaults) {
                        applyAdminDefaults();
                        // An explicit ?xref=... keeps the "show the requested record" behaviour;
                        // otherwise the administrator's show-all choices are not overridden.
                        if (!/[?&]xref=/.test(window.location.search)
                            && ('showAllIndividuals' in adminDefaults || 'showAllFamilies' in adminDefaults)) {
                            skipAutoSwitch = true;
                        }
                    }
                }

                function init(event) {
                    pairs.forEach(function (pair) {
                        var item = getItem(pair);
                        if (!item) { return; }
                        apply(item.checkbox, item.row);
                        if (!item.checkbox.dataset.mitBound) {
                            item.checkbox.dataset.mitBound = '1';
                            item.checkbox.addEventListener('change', function () {
                                var current = getItem(pair);
                                if (current) { apply(current.checkbox, current.row); }
                            });
                        }
                    });

                    // pairs are [checkbox, control]; the controls are what we listen to.
                    var indiPair = pairs[0], famPair = pairs[1];
                    [[indiPair, famPair], [famPair, indiPair]].forEach(function (link) {
                        var item = getItem(link[0]);
                        if (!item || item.control.dataset.mitSwitchBound) { return; }
                        item.control.dataset.mitSwitchBound = '1';
                        var handler = function () { switchSides(link[0], link[1]); };
                        // webtrees 2.2+ (Tom Select) dispatches a native "change" event on the
                        // original <select>; 2.0/2.1 (select2) only triggers it through jQuery.
                        item.control.addEventListener('change', handler);
                        if (window.jQuery) { window.jQuery(item.control).on('change', handler); }
                    });

                    // First load only: a prefilled selector (the report opened from an
                    // individual/family page via ?xref=...) must not stay hidden behind the
                    // "show all" default. Not on pageshow, to keep the user's own state.
                    if ((!event || event.type !== 'pageshow') && !skipAutoSwitch) {
                        var indi = getItem(indiPair), fam = getItem(famPair);
                        if (indi && fam) {
                            var indiSet = indi.control.value !== '', famSet = fam.control.value !== '';
                            if (indiSet && !famSet) { switchSides(indiPair, famPair); }
                            else if (famSet && !indiSet) { switchSides(famPair, indiPair); }
                        }
                    }
                }

                initForm();
                init();
                window.addEventListener('pageshow', init);
            })();
            </script>
JS,
            ['__MIT_MESSAGES__' => $messages, '__MIT_DEFAULTS__' => $defaults, '__MIT_ADMIN_URL__' => $admin_url]
        ) . "\n";
    }

    /**
     * Additional translations for module.
     *
     * @param string $language
     *
     * @return string[]
     */
    public function customTranslations(string $language): array
    {
        $translations = [];

        // The language comes from webtrees, but it is part of a file name: accept only language tags.
        if (preg_match('/^[A-Za-z]{2,3}(?:[-_][A-Za-z0-9]{2,8})*$/', $language) === 1) {
            $file = $this->resourcesFolder() . 'lang' . DIRECTORY_SEPARATOR . $language . '.php';

            if (is_file($file)) {
                $translations = self::loadTranslationFile($file);
            }
        }

        // The report title is the name of the module. Every place that translates it (title(), the report XML
        // files, the parameters page, the report header...) gets the sorting prefix from here, in every language
        // (also when the language has no translation of it and the English text is used).
        $title = $translations[self::REPORT_TITLE] ?? self::REPORT_TITLE;
        $translations[self::REPORT_TITLE] = self::TITLE_PREFIX . (is_string($title) ? $title : self::REPORT_TITLE);

        return $translations;
    }

    /**
     * Reads a translation file (a PHP file that returns an array of translations).
     *
     * The Translation class that webtrees uses for this changed between versions:
     * - webtrees 2.0 - 2.2: Fisharebest\Localization\Translation, "new Translation($file)->asArray()"
     * - webtrees 2.3:       Fisharebest\Webtrees\I18N\Translation, "Translation::fromPhpFile($file)->toArray()"
     * The class is looked up when it is needed, so a webtrees version that does not have it is not a problem.
     *
     * @param string $file
     *
     * @return array<string,string>
     */
    private static function loadTranslationFile(string $file): array
    {
        $new_class = 'Fisharebest\\Webtrees\\I18N\\Translation';
        $old_class = 'Fisharebest\\Localization\\Translation';

        if (class_exists($new_class) && method_exists($new_class, 'fromPhpFile')) {
            return $new_class::fromPhpFile($file)->toArray();
        }

        if (class_exists($old_class)) {
            return (new $old_class($file))->asArray();
        }

        // Neither class is available: the language files are plain PHP files that return an array.
        $translations = include $file;

        return is_array($translations) ? $translations : [];
    }

    /**
     * The exception that webtrees uses for "403 Forbidden" depends on the version:
     * - webtrees 2.0:       Fisharebest\Webtrees\Exceptions\HttpAccessDeniedException
     * - webtrees 2.1 - 2.2: Fisharebest\Webtrees\Http\Exceptions\HttpAccessDeniedException
     * - webtrees 2.3:       Fisharebest\Webtrees\Http\Exceptions\HttpForbiddenException
     *
     * @return Throwable
     */
    private static function accessDeniedException(): Throwable
    {
        $classes = [
            'Fisharebest\\Webtrees\\Http\\Exceptions\\HttpForbiddenException',
            'Fisharebest\\Webtrees\\Http\\Exceptions\\HttpAccessDeniedException',
            'Fisharebest\\Webtrees\\Exceptions\\HttpAccessDeniedException',
        ];

        foreach ($classes as $class) {
            if (class_exists($class)) {
                return new $class();
            }
        }

        return new \RuntimeException('Forbidden', 403);
    }

    /**
     * A breaking change in webtrees 2.2.0 changes how the classes are retrieved.
     * This function allows support for both 2.1.X and 2.2.X versions
     * @param $class
     * @return mixed
     */
    static function getClass($class)
    {
        if (version_compare(Webtrees::VERSION, '2.2.0', '>=')) {
            return Registry::container()->get($class);
        } else {
            return app($class);
        }
    }

    /**
     * Inputs declared in the report XML file.
     *
     * @return array<string,array{type:string,lookup:string,default:?string,options:array<int,string>}>
     */
    private static function declaredReportInputs(string $xml_filename): array
    {
        static $cache = [];

        if (isset($cache[$xml_filename])) {
            return $cache[$xml_filename];
        }

        $inputs   = [];
        $previous = libxml_use_internal_errors(true);
        $xml      = simplexml_load_file($xml_filename, \SimpleXMLElement::class, LIBXML_NONET);
        libxml_use_internal_errors($previous);

        if ($xml !== false) {
            foreach ($xml->xpath('//Input') ?: [] as $input) {
                $name = (string) $input['name'];

                if ($name === '') {
                    continue;
                }

                $options = [];
                foreach (explode('|', (string) $input['options']) as $option) {
                    $key = trim(explode('=>', $option, 2)[0]);
                    if ($key !== '') {
                        $options[] = $key;
                    }
                }

                $inputs[$name] = [
                    'type'    => (string) $input['type'],
                    'lookup'  => (string) $input['lookup'],
                    'default' => isset($input['default']) ? (string) $input['default'] : null,
                    'options' => $options,
                ];
            }
        }

        return $cache[$xml_filename] = $inputs;
    }

    /**
     * Security: build the report variables ONLY from the inputs declared in the report XML,
     * normalising every value according to its declared type. Anything undeclared is dropped.
     * This prevents parameter injection into the CONTAINS_R filter string (NEEDLE='...'),
     * "$var" self-references in the variable substitution loop, and out-of-range select values.
     *
     * @param array<mixed> $raw Raw "vars" query parameter
     *
     * @return array<string,string> name => sanitised value
     */
    public static function sanitizeReportVars(string $xml_filename, array $raw): array
    {
        $clean = [];

        foreach (self::declaredReportInputs($xml_filename) as $name => $def) {
            $value = $raw[$name] ?? '';

            // <Input lookup="DATE"> may be submitted as ['day','month','year'].
            if (is_array($value)) {
                $parts = [];
                foreach (['day', 'month', 'year'] as $part) {
                    if (isset($value[$part]) && is_scalar($value[$part]) && trim((string) $value[$part]) !== '') {
                        $parts[] = trim((string) $value[$part]);
                    }
                }
                $value = implode(' ', $parts);
            }

            $value = is_scalar($value) ? (string) $value : '';
            $value = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $value) ?? '';
            $value = mb_check_encoding($value, 'UTF-8') ? trim($value) : '';

            switch ($def['type']) {
                case 'checkbox':
                    // Browsers submit "on" for a checked box without a value attribute.
                    $value = ($value !== '' && $value !== '0' && strtolower($value) !== 'off') ? 'on' : '';
                    break;

                case 'select':
                    if (!in_array($value, $def['options'], true) && !in_array(rawurldecode($value), $def['options'], true)) {
                        $value = $def['default'] ?? ($def['options'][0] ?? '');
                    }
                    break;

                default:
                    if ($def['lookup'] === '') {
                        // Free text. Besides the strictly sanitised "$name", two extra variables:
                        //  - "$name_b64": the exact text (any character) as base64url. Its alphabet has no quotes,
                        //    spaces, "$" or "\", so it can travel inside key='value' filter strings safely.
                        //    The parser decodes it (NEEDLE_B64) and still applies preg_quote().
                        //  - "$name_show": for DISPLAY only; keeps quotes and symbols, drops "$", "@", "<", ">".
                        $text = mb_substr($value, 0, 100, 'UTF-8');

                        $clean[$name . '_b64']  = rtrim(strtr(base64_encode($text), '+/', '-_'), '=');
                        $clean[$name . '_show'] = self::defuseArithmetic(trim(preg_replace('/[$@<>]+/u', '', $text) ?? ''));
                    }

                    $value = self::sanitizeTextVar($def['lookup'], $value);
                    break;
            }

            $clean[$name] = $value;
        }

        return $clean;
    }

    private static function sanitizeTextVar(string $lookup, string $value): string
    {
        switch ($lookup) {
            case 'INDI':
            case 'FAM':
            case 'SOUR':
            case 'REPO':
            case 'NOTE':
            case 'OBJE':
            case 'SUBM':
                // GEDCOM xref: letters, digits and a few separators only.
                return preg_match('/^[A-Za-z0-9_.:-]{0,30}$/', $value) === 1 ? $value : '';

            case 'DATE':
                // GEDCOM date text, e.g. "BET 1900 AND 1910", "15 JAN 2020", "1900/01".
                return mb_substr(preg_replace('/[^\p{L}\p{N} .\/-]+/u', '', $value) ?? '', 0, 40);

            default:
                // Free text (e.g. filter_rt). It is later embedded in a key='value' filter string
                // and a regular expression: remove quotes, "$", "\" and "@" and cap the length.
                return self::defuseArithmetic(mb_substr(trim(preg_replace('/[\'"`$\\\\@]+/u', '', $value) ?? ''), 0, 100));
        }
    }

    /** Only HTML or PDF are valid report formats. */
    /** @param mixed $format */
    public static function normalizeFormat($format): string
    {
        return $format === 'PDF' ? 'PDF' : 'HTML';
    }

    /** Only "view" or "download" are valid destinations. */
    /** @param mixed $destination */
    public static function normalizeDestination($destination): string
    {
        return $destination === 'download' ? 'download' : 'view';
    }

    /** Safe file name (no quotes, CR/LF or path separators) for Content-Disposition. */
    public static function safeDownloadName(string $report): string
    {
        $name = trim(preg_replace('/[^A-Za-z0-9._-]+/', '_', $report) ?? '', '._');

        return $name === '' ? 'report' : $name;
    }

    /**
     * The report engine passes any variable value that looks like "1+1" to Symfony's ExpressionLanguage
     * (where e.g. "1+1..99999999" builds a huge array). Insert an invisible WORD JOINER (U+2060) before the
     * operator so user text is never mistaken for an arithmetic expression; the text looks the same.
     */
    private static function defuseArithmetic(string $text): string
    {
        return preg_replace('/(?<=\d)(\s*)([-+*\/])(?=\s*\d)/u', '$1' . "\u{2060}" . '$2', $text) ?? '';
    }
}
