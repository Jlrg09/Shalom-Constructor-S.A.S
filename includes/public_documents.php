<?php
declare(strict_types=1);

function publicDocumentCatalog(): array
{
    return [
        'datos' => [
            'title_key' => 'doc_data_title',
            'filename' => 'politica-tratamiento-datos.pdf',
            'is_policy' => true,
            'approval_date' => null,
        ],
        'mision-vision' => [
            'title_key' => 'doc_mission_vision_title',
            'filename' => 'mision-vision.pdf',
            'is_policy' => false,
            'approval_date' => null,
        ],
        'confidencialidad' => [
            'title_key' => 'doc_confidentiality_title',
            'filename' => 'politica-confidencialidad.pdf',
            'is_policy' => true,
            'approval_date' => null,
        ],
        'etica' => [
            'title_key' => 'doc_ethics_title',
            'filename' => 'codigo-etica.pdf',
            'is_policy' => true,
            'approval_date' => null,
        ],
    ];
}
