<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Document;
use App\Models\User;
use App\Support\DocumentCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds a ready-to-explore workspace.
 *
 * The three documents are inserted as DRAFTS — their intake answers are saved,
 * but they have not been drafted yet. Drafting needs the Anthropic API key and
 * a network call, so that step is left to the user: log in, open a document,
 * and click "Draft with AI". The README explains this.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::create([
            'name' => 'Northwind Studio',
        ]);

        $user = User::create([
            'company_id' => $company->id,
            'name' => 'Demo User',
            'email' => 'demo@northwind.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // Three realistic briefs, one per document type, ready to draft.
        $documents = [
            [
                'doc_type' => 'nda',
                'intake' => [
                    'governing_law' => 'England & Wales',
                    'effective_date' => '',
                    'party_one' => 'Northwind Studio Ltd',
                    'party_two' => 'Brightpath Marketing Ltd',
                    'direction' => 'Mutual (both parties disclose)',
                    'purpose' => 'Exploring a possible collaboration on a joint product launch.',
                    'confidential_scope' => 'Designs, customer data, financial information, and unreleased product plans shared by either side.',
                    'term' => '3 years from the date of disclosure',
                ],
            ],
            [
                'doc_type' => 'freelance_contract',
                'intake' => [
                    'governing_law' => 'State of California, USA',
                    'effective_date' => '',
                    'freelancer' => 'Jordan Reyes',
                    'client' => 'Northwind Studio Ltd',
                    'scope' => 'A set of 12 custom illustrations for the client\'s mobile app onboarding flow, delivered as layered source files plus exported PNG and SVG assets.',
                    'compensation' => '$3,600 fixed fee — 50% on signing, 50% on final delivery',
                    'ip_ownership' => 'Client owns all deliverables on payment',
                    'deadline' => 'Final delivery within 6 weeks of signing',
                ],
            ],
            [
                'doc_type' => 'privacy_policy',
                'intake' => [
                    'governing_law' => 'European Union (GDPR)',
                    'effective_date' => '',
                    'company_name' => 'Northwind Studio Ltd',
                    'service_name' => 'Northwind Mailbox',
                    'data_collected' => 'Account name and email address, billing details, IP address, and product usage analytics.',
                    'data_purpose' => 'To provide and improve the service, process payments, send service updates, and detect and prevent abuse.',
                    'third_parties' => 'Stripe (payment processing), Amazon Web Services (hosting), and Postmark (transactional email).',
                    'contact_email' => 'privacy@northwind.test',
                ],
            ],
        ];

        foreach ($documents as $d) {
            Document::create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'doc_type' => $d['doc_type'],
                'title' => DocumentCatalog::name($d['doc_type']),
                'status' => Document::STATUS_DRAFT,
                'intake' => $d['intake'],
            ]);
        }

        $this->command?->info('Legal Drafts demo workspace ready.');
        $this->command?->info('  Login:  demo@northwind.test  /  password');
        $this->command?->info('  Next:   open a document and click "Draft with AI".');
    }
}
