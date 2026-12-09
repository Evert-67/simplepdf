<?php
namespace CodePug\SimplePDF;

/** Product planning metadata only; never use this as a licence/security check. */
final class Features
{
    public static function all(): array
    {
        return [
            'legacy' => ['label' => 'Existing buttons, shortcodes and native administration', 'edition' => 'Free', 'status' => 'Retained with Dompdf; legacy layouts need review'],
            'forms' => ['label' => 'Integrated forms and named fields', 'edition' => 'Free', 'status' => 'Administrator form and checklist PDF preview; page integration planned'],
            'templates' => ['label' => 'Visual editor, HTML/CSS and PDF preview', 'edition' => 'Free', 'status' => 'Implemented in dev.8'],
            'house_style' => ['label' => 'One shared house style and template CSS', 'edition' => 'Free', 'status' => 'Implemented in dev.8'],
            'brands' => ['label' => 'Multiple named house styles', 'edition' => 'Pro', 'status' => 'Proposed'],
            'conditions' => ['label' => 'Conditional sections, repeating rows and calculations', 'edition' => 'Pro', 'status' => 'Proposed'],
            'designer' => ['label' => 'Advanced visual layouts and reusable components', 'edition' => 'Pro', 'status' => 'Proposed'],
            'automation' => ['label' => 'Batch exports and delivery integrations', 'edition' => 'Pro', 'status' => 'Proposed'],
            'service' => ['label' => 'Premium template packs, updates and priority support', 'edition' => 'Pro', 'status' => 'Proposed'],
        ];
    }
}
