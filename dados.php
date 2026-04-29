<?php
// Evita erro de session_start duplicado
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// PRODUTOS PADRÃO DO SISTEMA
$produtos = [
    'marmitas' => [
        1 => [
            'nome' => 'Marmita Simples',
            'preco' => 15.00,
            'img' => 'https://via.placeholder.com/300x200',
            'tamanho' => 'P'
        ],
        2 => [
            'nome' => 'Marmita Completa',
            'preco' => 22.00,
            'img' => 'https://via.placeholder.com/300x200',
            'tamanho' => 'M'
        ]
    ],

    'bebidas' => [
        1 => [
            'nome' => 'Refrigerante Lata',
            'preco' => 5.00,
            'img' => 'https://via.placeholder.com/300x200'
        ],
        2 => [
            'nome' => 'Suco Natural',
            'preco' => 7.00,
            'img' => 'https://via.placeholder.com/300x200'
        ]
    ]
];