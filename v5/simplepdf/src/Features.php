<?php
namespace CodePug\SimplePDF;

/** Product planning metadata only; never use this as a licence/security check. */
final class Features
{
    public static function all(): array
    {
        return [
            'legacy' => ['label' => 'All existing 4.4 features and migration', 'edition' => 'Free', 'status' => 'Preserved in 4.4; migration planned'],
            'forms' => ['label' => 'Integrated forms and named fields', 'edition' => 'Free', 'status' => 'Administrator form and checklist PDF preview; page integration planned'],
            'templates' => ['label' => 'Basic template blocks and test-data preview', 'edition' => 'Free', 'status' => 'Planned'],
            'conditions' => ['label' => 'Conditional sections, repeating rows and calculations', 'edition' => 'Pro', 'status' => 'Proposed'],
            'designer' => ['label' => 'Advanced visual layouts and reusable components', 'edition' => 'Pro', 'status' => 'Proposed'],
            'automation' => ['label' => 'Batch exports and delivery integrations', 'edition' => 'Pro', 'status' => 'Proposed'],
            'service' => ['label' => 'Premium template packs, updates and priority support', 'edition' => 'Pro', 'status' => 'Proposed'],
        ];
    }
}
