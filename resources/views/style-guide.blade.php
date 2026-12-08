<x-layouts.app title="Design system" description="Internal preview of the Kosova360 visual design system.">
    <div class="pc-page">
        <div class="pc-container">
            <header class="pc-stack">
                <x-breadcrumbs :items="[
                    ['label' => 'Home', 'href' => route('home')],
                    ['label' => 'Design system'],
                ]" />
                <div>
                    <p class="pc-eyebrow">Internal component preview</p>
                    <h1 class="pc-page-title">Kosova360 design system</h1>
                    <p class="pc-description">
                        A shared, accessible visual foundation for public services, local communities, and participation across Kosovo.
                    </p>
                </div>
            </header>

            <nav class="pc-section" aria-label="Design system sections">
                <x-tabs :tabs="[
                    ['id' => 'overview', 'label' => 'Overview', 'href' => '#overview'],
                    ['id' => 'colors', 'label' => 'Colors', 'href' => '#colors'],
                    ['id' => 'systems', 'label' => 'Systems', 'href' => '#systems'],
                    ['id' => 'components', 'label' => 'Components', 'href' => '#components'],
                    ['id' => 'forms', 'label' => 'Forms', 'href' => '#forms'],
                ]" active="overview" label="Design system sections" />
            </nav>

            <section id="overview" class="pc-section" aria-labelledby="overview-title">
                <p class="pc-eyebrow">01 · Foundation</p>
                <h2 id="overview-title" class="pc-section-title">Clear hierarchy, calm layouts</h2>
                <div class="pc-grid-2 mt-4">
                    <x-card>
                        <div class="pc-stack">
                            <p class="pc-eyebrow">Page title · 32–44 px</p>
                            <h3 class="pc-page-title" style="font-size: clamp(2rem, 3vw, 2.5rem);">Services designed around people</h3>
                            <h4 class="pc-section-title">A useful section heading</h4>
                            <p class="pc-subheading">An informative card title</p>
                            <p class="pc-caption">Supporting text gives important context without competing with the task.</p>
                            <p class="pc-small">Small supplementary text remains legible and purposeful.</p>
                        </div>
                    </x-card>
                    <x-card>
                        <div class="pc-stack">
                            <h3 class="pc-subheading">A measured, accessible layout</h3>
                            <p class="pc-caption">
                                Inter is paired with system-font fallbacks and Latin Extended and Cyrillic font subsets for Albanian and Serbian text.
                            </p>
                            <p class="pc-caption" lang="sq">Shërbime publike të sigurta dhe të qasshme për të gjithë.</p>
                            <p class="pc-caption" lang="sr">Безбедне и доступне јавне услуге за све.</p>
                            <p class="pc-caption" lang="en">Trusted and accessible public services for everyone.</p>
                            <div class="pc-component-row">
                                <x-button href="#components" variant="primary">Primary link</x-button>
                                <x-button href="#forms" variant="outline">Secondary link</x-button>
                            </div>
                        </div>
                    </x-card>
                </div>
            </section>

            <section id="colors" class="pc-section" aria-labelledby="colors-title">
                <p class="pc-eyebrow">02 · Semantic color tokens</p>
                <h2 id="colors-title" class="pc-section-title">A restrained, consistent palette</h2>
                <div class="pc-grid-4 mt-4">
                    <div class="pc-token-swatch"><span class="pc-token-swatch-color" style="--swatch: var(--pc-brand-primary)"></span><span><strong>Brand blue</strong><span>#0067B1</span></span></div>
                    <div class="pc-token-swatch"><span class="pc-token-swatch-color" style="--swatch: var(--pc-brand-secondary)"></span><span><strong>Brand gold</strong><span>#FFE153</span></span></div>
                    <div class="pc-token-swatch"><span class="pc-token-swatch-color" style="--swatch: var(--pc-brand-accent)"></span><span><strong>Supporting blue</strong><span>#77AED5</span></span></div>
                    <div class="pc-token-swatch"><span class="pc-token-swatch-color" style="--swatch: var(--pc-brand-dark)"></span><span><strong>Dark background</strong><span>#063B60</span></span></div>
                    <div class="pc-token-swatch"><span class="pc-token-swatch-color" style="--swatch: var(--pc-background)"></span><span><strong>Background</strong><span>#F6F9FC</span></span></div>
                    <div class="pc-token-swatch"><span class="pc-token-swatch-color" style="--swatch: var(--pc-surface)"></span><span><strong>Surface</strong><span>#FFFFFF</span></span></div>
                    <div class="pc-token-swatch"><span class="pc-token-swatch-color" style="--swatch: var(--pc-text-primary)"></span><span><strong>Text primary</strong><span>#172638</span></span></div>
                    <div class="pc-token-swatch"><span class="pc-token-swatch-color" style="--swatch: var(--pc-border)"></span><span><strong>Border</strong><span>#E1E7EF</span></span></div>
                    <div class="pc-token-swatch"><span class="pc-token-swatch-color" style="--swatch: var(--pc-success)"></span><span><strong>Success</strong><span>#176B48</span></span></div>
                    <div class="pc-token-swatch"><span class="pc-token-swatch-color" style="--swatch: var(--pc-warning)"></span><span><strong>Warning</strong><span>#85520D</span></span></div>
                    <div class="pc-token-swatch"><span class="pc-token-swatch-color" style="--swatch: var(--pc-danger)"></span><span><strong>Danger</strong><span>#A33131</span></span></div>
                    <div class="pc-token-swatch"><span class="pc-token-swatch-color" style="--swatch: var(--pc-info)"></span><span><strong>Information</strong><span>#0067B1</span></span></div>
                </div>
            </section>

            <section id="systems" class="pc-section" aria-labelledby="systems-title">
                <p class="pc-eyebrow">03 · One platform, four systems</p>
                <h2 id="systems-title" class="pc-section-title">Distinct accents within one identity</h2>
                <div class="pc-grid-4 mt-4">
                    <article class="pc-system-panel" style="--system-color: var(--pc-primary)">
                        <x-system-badge system="police" />
                        <h3>Police Services</h3>
                        <p>Logo-derived blue and neutral surfaces for trusted public-safety services.</p>
                    </article>
                    <article class="pc-system-panel" style="--system-color: var(--pc-secondary)">
                        <x-system-badge system="community" />
                        <h3>My Community</h3>
                        <p>Logo-derived blue and neutral surfaces for local reports and municipal information.</p>
                    </article>
                    <article class="pc-system-panel" style="--system-color: var(--pc-community)">
                        <x-system-badge system="together" />
                        <h3>Together Kosovo</h3>
                        <p>Logo-derived blue and restrained gold for volunteering and civic action.</p>
                    </article>
                    <article class="pc-system-panel" style="--system-color: var(--pc-smart)">
                        <x-system-badge system="smart" />
                        <h3>Smart Kosovo</h3>
                        <p>Consistent brand blue and neutral surfaces for maps and shared information.</p>
                    </article>
                </div>
            </section>

            <section id="components" class="pc-section pc-stack" aria-labelledby="components-title">
                <div>
                    <p class="pc-eyebrow">04 · Interface components</p>
                    <h2 id="components-title" class="pc-section-title">Reusable, purposeful building blocks</h2>
                </div>

                <x-card>
                    <div class="pc-stack">
                        <h3 class="pc-subheading">Links and button variants</h3>
                        <div class="pc-component-row">
                            <x-button href="#forms" variant="primary">Primary</x-button>
                            <x-button href="#forms" variant="secondary">Secondary</x-button>
                            <x-button href="#forms" variant="outline">Outline</x-button>
                            <x-button href="#systems" variant="community">Community</x-button>
                            <x-button href="#colors" variant="ghost">Quiet link</x-button>
                            <x-button href="#components" variant="danger">Safety action</x-button>
                            <x-button href="#forms" size="sm">Compact</x-button>
                            <x-button href="#forms" size="lg">Large</x-button>
                            <x-icon-button icon="bell" label="View notification examples" href="#components" />
                        </div>
                    </div>
                </x-card>

                <x-card>
                    <div class="pc-stack">
                        <h3 class="pc-subheading">Report status</h3>
                        <div class="pc-component-row">
                            <x-status-badge status="pending">Awaiting review</x-status-badge>
                            <x-status-badge status="in-progress">In progress</x-status-badge>
                            <x-status-badge status="approved">Approved</x-status-badge>
                            <x-status-badge status="completed">Completed</x-status-badge>
                            <x-status-badge status="rejected">Needs attention</x-status-badge>
                            <x-status-badge status="urgent">Urgent</x-status-badge>
                        </div>
                        <p class="pc-caption">Each status keeps a readable label and icon-like marker; meaning never depends on color alone.</p>
                    </div>
                </x-card>

                <div class="pc-grid-2">
                    <x-alert type="success" title="Update saved">Your information has been saved successfully.</x-alert>
                    <x-alert type="info" title="What happens next">The relevant team will review this information.</x-alert>
                    <x-alert type="warning" title="Please review">Some details may need confirmation before continuing.</x-alert>
                    <x-alert type="danger" title="Action required">Check the highlighted field and try again.</x-alert>
                </div>

                <div class="pc-grid-2">
                    <x-card>
                        <div class="pc-stack">
                            <h3 class="pc-subheading">Breadcrumbs and pagination</h3>
                            <x-breadcrumbs :items="[
                                ['label' => 'Home', 'href' => route('home')],
                                ['label' => 'Community', 'href' => '#systems'],
                                ['label' => 'Report details'],
                            ]" />
                            <x-pagination current-page="2" last-page="5" previous-url="#overview" next-url="#forms" label="Example results" />
                        </div>
                    </x-card>
                    <x-card>
                        <div class="pc-stack">
                            <h3 class="pc-subheading">Native dropdown and dialog</h3>
                            <div class="pc-component-row">
                                <x-dropdown label="Browse examples">
                                    <a href="#colors">Color palette</a>
                                    <a href="#systems">Platform systems</a>
                                    <a href="#forms">Form components</a>
                                </x-dropdown>
                                <x-button type="button" variant="outline" data-modal-open="component-preview-modal">
                                    Open accessible dialog
                                </x-button>
                            </div>
                        </div>
                    </x-card>
                </div>

                <x-modal id="component-preview-modal" title="A clear confirmation">
                    <p class="pc-caption">Dialog content stays focused, can be closed with Escape, and returns to the browser’s native keyboard behavior.</p>
                    <div class="pc-component-row mt-4">
                        <x-button type="button" variant="outline" data-modal-close>Close dialog</x-button>
                    </div>
                </x-modal>

                <div class="pc-grid-2">
                    <x-card>
                        <div class="pc-stack">
                            <h3 class="pc-subheading">Empty state</h3>
                            <x-empty-state title="Nothing to show yet" description="When an update is available, it will appear here with the next step clearly explained." icon="clipboard-list">
                                <x-slot:action>
                                    <x-button href="#forms" variant="outline" size="sm">Explore form styles</x-button>
                                </x-slot:action>
                            </x-empty-state>
                        </div>
                    </x-card>
                    <x-card>
                        <div class="pc-stack">
                            <h3 class="pc-subheading">Loading state</h3>
                            <p class="pc-caption">Static component preview; reduce-motion preferences are respected.</p>
                            <x-loading-state label="Loading state example (static preview)" />
                        </div>
                    </x-card>
                </div>
            </section>

            <section id="forms" class="pc-section pc-stack" aria-labelledby="forms-title">
                <div>
                    <p class="pc-eyebrow">05 · Accessible form foundations</p>
                    <h2 id="forms-title" class="pc-section-title">Clear labels, guidance, and recovery</h2>
                    <p class="pc-description">These are component examples only—not a report submission form.</p>
                </div>

                <x-card>
                    <div class="pc-stack">
                        <h3 class="pc-subheading">Multi-step progress</h3>
                        <x-form.progress :steps="['Your details', 'Location', 'Review']" :current-step="2" />
                    </div>
                </x-card>

                <x-card>
                    <div class="pc-form-grid">
                        <x-form.input name="sample-name" label="Full name" placeholder="Enter your name" required
                                      help="Use the name you want the service team to address you by." />
                        <x-form.select name="sample-municipality" label="Municipality" required
                                       help="Choose the municipality relevant to your request.">
                            <option value="">Select a municipality</option>
                            <option value="prishtina">Prishtina</option>
                            <option value="prizren">Prizren</option>
                        </x-form.select>
                        <x-form.search name="sample-search" label="Search public information" placeholder="Search announcements or places" />
                        <x-form.input name="sample-reference" label="Reference number" value="PC-2026-00128"
                                      error="Enter a valid reference number." />
                        <x-form.textarea name="sample-description" label="Additional details" rows="4"
                                         placeholder="Share relevant details in clear, concise language."
                                         help="Do not include sensitive personal information unless it is required." />
                        <x-form.file-upload name="sample-attachments" label="Supporting files" accept=".jpg,.jpeg,.png,.pdf"
                                            multiple help="File types and size limits are configured by the service." />
                        <x-form.checkbox name="sample-confirmation" label="I have reviewed this information"
                                         help="This example demonstrates checkbox spacing and keyboard focus." />
                        <fieldset class="pc-field">
                            <legend class="pc-label">Preferred contact method</legend>
                            <x-form.radio name="sample-contact" value="email" label="Email" />
                            <x-form.radio name="sample-contact" value="phone" label="Phone" />
                        </fieldset>
                    </div>
                </x-card>
            </section>
        </div>
    </div>
</x-layouts.app>
