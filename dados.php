<?php
// ============================================================
//  DADOS DO RESTAURANTE – Água Limpa  (v2)
// ============================================================

$restaurante = [
    'nome'     => 'Água Limpa',
    'slogan'   => 'Comida caseira com carinho',
    'whatsapp' => '5511999999999', // ← somente dígitos, com DDI
    'taxa'     => 7.00,
];

// ── PROTEÍNAS ────────────────────────────────────────────────
$proteinas = [
    'Frango Grelhado',
    'Frango Frito',
    'Carne Moída',
    'Bife Acebolado',
    'Iscas de Carne',
    'Peixe Grelhado',
    'Ovo Estrelado',
    'Linguiça',
];

// ── TAMANHOS → configuração de proteínas ────────────────────
$tamanhos = [
    'Pequena' => ['max_proteinas' => 1, 'salada' => false],
    'Média'   => ['max_proteinas' => 2, 'salada' => false],
    'Grande'  => ['max_proteinas' => 3, 'salada' => false],
    'Família' => ['max_proteinas' => 4, 'salada' => true ],
];

// ── PRODUTOS ─────────────────────────────────────────────────
$produtos = [

    // ── MARMITAS ─────────────────────────────────────────────
    'marmitas' => [

        'pequena' => [
            'nome'      => 'Marmita Pequena',
            'descricao' => 'Arroz, feijão, farofa e 1 proteína à sua escolha. '
                         . 'Ideal para uma refeição individual e caprichada.',
            'preco'     => ['Pequena' => 18.90],
            'img'       => 'https://images.unsplash.com/photo-1547592180-85f173990554?w=600&q=80',
            'tipo'      => 'marmita',
        ],

        'media' => [
            'nome'      => 'Marmita Média',
            'descricao' => 'Arroz, feijão, farofa e 2 proteínas à sua escolha. '
                         . 'Para quem tem um apetite um pouco maior.',
            'preco'     => ['Média' => 22.90],
            'img'       => 'https://images.unsplash.com/photo-1512058564366-18510be2db19?w=600&q=80',
            'tipo'      => 'marmita',
        ],

        'grande' => [
            'nome'      => 'Marmita Grande',
            'descricao' => 'Arroz, feijão, farofa e 3 proteínas à sua escolha. '
                         . 'Uma refeição completa e bem servida.',
            'preco'     => ['Grande' => 32.90],
            'img'       => 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=600&q=80',
            'tipo'      => 'marmita',
        ],

        'familia' => [
            'nome'      => 'Marmita Família',
            'descricao' => 'Arroz, feijão, farofa, salada e de 2 a 4 proteínas à sua escolha. '
                         . 'Perfeita para dividir ou para quem está com muita fome!',
            'preco'     => ['Família' => 50.00],
            'img'       => 'https://images.unsplash.com/photo-1490645935967-10de6ba17061?w=600&q=80',
            'tipo'      => 'marmita',
        ],
    ],

    // ── BEBIDAS ──────────────────────────────────────────────
    'bebidas' => [

        'suco-laranja' => [
            'nome'      => 'Suco Natural',
            'descricao' => 'Suco natural espremido na hora, sem conservantes e sem açúcar adicional. '
                         . 'Disponível em vários sabores.',
            'preco'     => 7.50,
            // 'sabores' → lista de opções que o cliente pode escolher
            'sabores'   => [
                'Laranja',
                'Maracujá',
                'Goiaba',
                'Abacaxi',
                'Melancia',
                'Limão',
            ],
            'img'       => 'https://images.unsplash.com/photo-1621506289937-a8e4df240d0b?w=600&q=80',
            'tipo'      => 'bebida',
        ],

        'agua' => [
            'nome'      => 'Água Mineral',
            'descricao' => 'Água mineral natural 500 ml, gelada.',
            'preco'     => 3.00,
            'sabores'   => [
                'Sem gás',
                'Com gás',
            ],
            'img'       => 'https://images.unsplash.com/photo-1548839140-29a749e1cf4d?w=600&q=80',
            'tipo'      => 'bebida',
        ],

        'refrigerante' => [
            'nome'      => 'Refrigerante Lata',
            'descricao' => 'Lata 350 ml gelada. Escolha o sabor desejado.',
            'preco'     => 5.50,
            'sabores'   => [
                'Coca-Cola',
                'Coca-Cola Zero',
                'Guaraná Antarctica',
                'Guaraná Zero',
                'Sprite',
                'Fanta Laranja',
            ],
            'img'       => 'https://images.unsplash.com/photo-1629203851122-3726ecdf080e?w=600&q=80',
            'tipo'      => 'bebida',
        ],

        'cafe' => [
            'nome'      => 'Café Coado',
            'descricao' => 'Café coado artesanal, forte e aromático. Copo térmico 200 ml.',
            'preco'     => 4.00,
            // Sem sabores definidos → campo livre no produto.php
            'sabores'   => [],
            'img'       => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?w=600&q=80',
            'tipo'      => 'bebida',
        ],
    ],
];

// ── HELPERS ──────────────────────────────────────────────────
function iconeCat(string $cat): string {
    return match($cat) {
        'marmitas' => '🍱',
        'bebidas'  => '🥤',
        default    => '🍽',
    };
}