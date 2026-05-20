<?php

namespace App\Support;

/**
 * The catalog of legal document types this app can draft.
 *
 * Each type declares the intake fields shown to the user; those answers become
 * the drafting brief handed to the AI. Adding a new document type is a pure
 * data change in this file — no new controller, route, or view is required.
 *
 * Field shape:
 *   key         string   intake array key + form input name
 *   label       string   shown above the input
 *   type        string   text | textarea | select | date
 *   required    bool     drives both the form and the validation rules
 *   placeholder string   optional example text
 *   help        string   optional hint shown under the input
 *   options     string[] choices, for select fields only
 */
class DocumentCatalog
{
    /**
     * Fields collected for every document, whatever its type.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function commonFields(): array
    {
        return [
            [
                'key' => 'governing_law',
                'label' => 'Governing law / jurisdiction',
                'type' => 'text',
                'required' => true,
                'placeholder' => 'e.g. England & Wales — or State of California, USA',
                'help' => 'The legal system the document should be written for.',
            ],
            [
                'key' => 'effective_date',
                'label' => 'Effective date',
                'type' => 'date',
                'required' => false,
                'help' => 'Leave blank to use the date the document is signed.',
            ],
        ];
    }

    /**
     * Every document type, keyed by its slug.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'nda' => [
                'name' => 'Non-Disclosure Agreement',
                'icon' => '🔒',
                'tagline' => 'Protect confidential information shared between two parties.',
                'fields' => [
                    ['key' => 'party_one', 'label' => 'First party (full legal name)', 'type' => 'text', 'required' => true,
                        'placeholder' => 'e.g. Northwind Studio Ltd'],
                    ['key' => 'party_two', 'label' => 'Second party (full legal name)', 'type' => 'text', 'required' => true],
                    ['key' => 'direction', 'label' => 'Direction', 'type' => 'select', 'required' => true,
                        'options' => ['One-way (first party discloses)', 'Mutual (both parties disclose)']],
                    ['key' => 'purpose', 'label' => 'Purpose the information will be used for', 'type' => 'textarea', 'required' => true,
                        'placeholder' => 'e.g. evaluating a possible partnership'],
                    ['key' => 'confidential_scope', 'label' => 'What counts as confidential information', 'type' => 'textarea', 'required' => false,
                        'placeholder' => 'e.g. source code, customer lists, pricing, unreleased plans'],
                    ['key' => 'term', 'label' => 'How long must confidentiality last?', 'type' => 'text', 'required' => false,
                        'placeholder' => 'e.g. 3 years from the date of disclosure'],
                ],
            ],

            'service_agreement' => [
                'name' => 'Service Agreement',
                'icon' => '🤝',
                'tagline' => 'Set the terms for ongoing services between a provider and a client.',
                'fields' => [
                    ['key' => 'provider', 'label' => 'Service provider', 'type' => 'text', 'required' => true],
                    ['key' => 'client', 'label' => 'Client', 'type' => 'text', 'required' => true],
                    ['key' => 'services', 'label' => 'Services to be provided', 'type' => 'textarea', 'required' => true,
                        'placeholder' => 'Describe the scope of work as clearly as possible.'],
                    ['key' => 'fees', 'label' => 'Fees & payment terms', 'type' => 'text', 'required' => true,
                        'placeholder' => 'e.g. $4,000 / month, invoiced monthly, net 14 days'],
                    ['key' => 'term', 'label' => 'Contract term / duration', 'type' => 'text', 'required' => false,
                        'placeholder' => 'e.g. 12 months, auto-renewing'],
                    ['key' => 'termination', 'label' => 'Termination & notice terms', 'type' => 'textarea', 'required' => false,
                        'placeholder' => 'e.g. either party may end the contract with 30 days written notice'],
                ],
            ],

            'freelance_contract' => [
                'name' => 'Freelance Contract',
                'icon' => '✏️',
                'tagline' => 'A focused agreement for a single freelance or contract project.',
                'fields' => [
                    ['key' => 'freelancer', 'label' => 'Freelancer / contractor name', 'type' => 'text', 'required' => true],
                    ['key' => 'client', 'label' => 'Client', 'type' => 'text', 'required' => true],
                    ['key' => 'scope', 'label' => 'Scope of work & deliverables', 'type' => 'textarea', 'required' => true,
                        'placeholder' => 'What will be delivered, in what format.'],
                    ['key' => 'compensation', 'label' => 'Rate & payment schedule', 'type' => 'text', 'required' => true,
                        'placeholder' => 'e.g. $60/hour invoiced biweekly — or $3,000 fixed, 50% upfront'],
                    ['key' => 'ip_ownership', 'label' => 'Who owns the finished work?', 'type' => 'select', 'required' => true,
                        'options' => [
                            'Client owns all deliverables on payment',
                            'Freelancer retains ownership, grants client a licence',
                            'Shared / to be negotiated per project',
                        ]],
                    ['key' => 'deadline', 'label' => 'Key dates or final deadline', 'type' => 'text', 'required' => false,
                        'placeholder' => 'e.g. final delivery within 6 weeks of signing'],
                ],
            ],

            'employment_offer' => [
                'name' => 'Employment Offer Letter',
                'icon' => '📋',
                'tagline' => 'A formal offer of employment with the key terms of the role.',
                'fields' => [
                    ['key' => 'employer', 'label' => 'Employer (company name)', 'type' => 'text', 'required' => true],
                    ['key' => 'candidate', 'label' => 'Candidate name', 'type' => 'text', 'required' => true],
                    ['key' => 'job_title', 'label' => 'Job title', 'type' => 'text', 'required' => true],
                    ['key' => 'compensation', 'label' => 'Salary & compensation', 'type' => 'text', 'required' => true,
                        'placeholder' => 'e.g. $95,000 / year plus standard benefits'],
                    ['key' => 'start_date', 'label' => 'Proposed start date', 'type' => 'text', 'required' => false,
                        'placeholder' => 'e.g. 1 September 2026, or "to be agreed"'],
                    ['key' => 'employment_type', 'label' => 'Employment type', 'type' => 'select', 'required' => true,
                        'options' => ['Full-time', 'Part-time', 'Fixed-term contract']],
                ],
            ],

            'website_terms' => [
                'name' => 'Website Terms of Service',
                'icon' => '🌐',
                'tagline' => 'The rules visitors agree to when they use your website or app.',
                'fields' => [
                    ['key' => 'company_name', 'label' => 'Company / operator name', 'type' => 'text', 'required' => true],
                    ['key' => 'service_name', 'label' => 'Website or app name', 'type' => 'text', 'required' => true],
                    ['key' => 'service_url', 'label' => 'Website URL', 'type' => 'text', 'required' => false,
                        'placeholder' => 'e.g. https://example.com'],
                    ['key' => 'service_description', 'label' => 'What the service does', 'type' => 'textarea', 'required' => true],
                    ['key' => 'accounts', 'label' => 'Do users create accounts?', 'type' => 'select', 'required' => true,
                        'options' => ['Yes — users register accounts', 'No — no user accounts']],
                    ['key' => 'payments', 'label' => 'Are there paid features?', 'type' => 'select', 'required' => true,
                        'options' => ['Free to use', 'Has paid plans / subscriptions', 'One-off purchases']],
                ],
            ],

            'privacy_policy' => [
                'name' => 'Privacy Policy',
                'icon' => '🛡️',
                'tagline' => 'Explain to users what personal data you collect and why.',
                'fields' => [
                    ['key' => 'company_name', 'label' => 'Company / operator name', 'type' => 'text', 'required' => true],
                    ['key' => 'service_name', 'label' => 'Website or app name', 'type' => 'text', 'required' => true],
                    ['key' => 'data_collected', 'label' => 'Personal data you collect', 'type' => 'textarea', 'required' => true,
                        'placeholder' => 'e.g. name, email, IP address, usage analytics, payment details'],
                    ['key' => 'data_purpose', 'label' => 'How you use that data', 'type' => 'textarea', 'required' => true,
                        'placeholder' => 'e.g. to provide the service, send updates, prevent fraud'],
                    ['key' => 'third_parties', 'label' => 'Third parties that process data', 'type' => 'textarea', 'required' => false,
                        'placeholder' => 'e.g. Stripe (payments), Google Analytics, AWS (hosting)'],
                    ['key' => 'contact_email', 'label' => 'Privacy contact email', 'type' => 'text', 'required' => true,
                        'placeholder' => 'e.g. privacy@example.com'],
                ],
            ],
        ];
    }

    public static function exists(string $type): bool
    {
        return array_key_exists($type, self::all());
    }

    /** @return array<string, mixed>|null */
    public static function find(string $type): ?array
    {
        return self::all()[$type] ?? null;
    }

    public static function name(string $type): string
    {
        return self::all()[$type]['name'] ?? 'Document';
    }

    public static function icon(string $type): string
    {
        return self::all()[$type]['icon'] ?? '📄';
    }

    /**
     * The full ordered field list for a type: common fields first, then the
     * type-specific ones.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function fieldsFor(string $type): array
    {
        $doc = self::find($type);

        if (! $doc) {
            return [];
        }

        return array_merge(self::commonFields(), $doc['fields']);
    }
}
