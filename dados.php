<?php

$restaurante = [
    'nome'      => 'Água Limpa',
    'slogan'    => 'Comida caseira com carinho',
    'whatsapp'  => '5516997556053', 
    'taxa'      => 7.00,           
];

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


$tamanhos = [
    'Pequena' => ['max_proteinas' => 1, 'salada' => false],
    'Média'   => ['max_proteinas' => 2, 'salada' => false],
    'Grande'  => ['max_proteinas' => 3, 'salada' => false],
    'Família' => ['max_proteinas' => 4, 'salada' => true ],
];


$produtos = [

    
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

    
    'bebidas' => [

        'suco-laranja' => [
            'nome'      => 'Suco de Laranja',
            'descricao' => 'Suco natural espremido na hora, sem conservantes e sem açúcar adicional. '
                         . 'Refrescante e cheio de vitamina C.',
            'preco'     => 7.50,
            'img'       => 'https://images.unsplash.com/photo-1621506289937-a8e4df240d0b?w=600&q=80',
            'tipo'      => 'bebida',
        ],

        'suco-maracuja' => [
            'nome'      => 'Suco de Maracujá',
            'descricao' => 'Maracujá fresco batido com água ou leite, levemente adoçado. '
                         . 'Calmante natural para acompanhar seu almoço.',
            'preco'     => 8.00,
            'img'       => 'https://images.unsplash.com/photo-1587049352846-4a222e784d38?w=600&q=80',
            'tipo'      => 'bebida',
        ],

        'agua' => [
            'nome'      => 'Água Mineral',
            'descricao' => 'Água mineral natural 500 ml, gelada e sem gás. '
                         . 'A escolha mais pura para hidratar o seu dia.',
            'preco'     => 3.00,
            'img'       => 'https://images.unsplash.com/photo-1548839140-29a749e1cf4d?w=600&q=80',
            'tipo'      => 'bebida',
        ],

        'refrigerante' => [
            'nome'      => 'Refrigerante Lata',
            'descricao' => 'Lata 350 ml gelada. Disponível em Coca-Cola, Guaraná e Sprite. '
                         . 'Informe sua preferência nas observações.',
            'preco'     => 5.50,
            'img'       => 'https://images.unsplash.com/photo-1629203851122-3726ecdf080e?w=600&q=80',
            'tipo'      => 'bebida',
        ],

        'cafe' => [
            'nome'      => 'Café Coado',
            'descricao' => 'Café coado artesanal, forte e aromático. '
                         . 'Servido em copo térmico de 200 ml.',
            'preco'     => 4.00,
            'img'       => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?w=600&q=80',
            'tipo'      => 'bebida',
        ],
    ],
];

function iconeCat(string $cat): string {
    return match($cat) {
        'marmitas' => '🍱',
        'bebidas'  => '🥤',
        default    => '🍽',
    };
}


function montarWhatsApp(
    array $carrinho,
    array $cliente,
    string $metodo,
    float $total,
    float $taxaEntrega,
    array $restaurante
): string {
    if (empty($carrinho)) return '#';

    $msg  = "🍱 *PEDIDO – {$restaurante['nome']}*\n";
    $msg .= str_repeat('─', 28) . "\n";

    foreach ($carrinho as $item) {
        $msg .= "\n*{$item['nome']}*";
        if (!empty($item['tamanho']))   $msg .= " ({$item['tamanho']})";
        $msg .= "  ×{$item['qtd']}\n";
        if (!empty($item['proteinas'])) $msg .= "  🥩 " . implode(', ', $item['proteinas']) . "\n";
        if (!empty($item['obs']))       $msg .= "  📝 {$item['obs']}\n";
        $msg .= "  💰 R$ " . number_format($item['preco'] * $item['qtd'], 2, ',', '.') . "\n";
    }

    $msg .= "\n" . str_repeat('─', 28) . "\n";
    if ($taxaEntrega > 0) {
        $msg .= "🛵 Taxa de entrega: R$ " . number_format($taxaEntrega, 2, ',', '.') . "\n";
    }
    $msg .= "*Total: R$ " . number_format($total, 2, ',', '.') . "*\n\n";
    // ── Uso de ?? para evitar warnings quando o perfil ainda não foi preenchido
    $msg .= "👤 *Cliente:* " . ($cliente['nome']     ?? 'Não informado') . "\n";
    $msg .= "📱 *Telefone:* " . ($cliente['telefone'] ?? 'Não informado') . "\n";

    $metodoLabel = ($metodo === 'entrega') ? '🚚 Entrega a domicílio' : '🏠 Retirada no local';
    $msg .= "📦 *Método:* {$metodoLabel}\n";

    if ($metodo === 'entrega' && !empty($cliente['endereco'])) {
        $msg .= "📍 *Endereço:* {$cliente['endereco']}\n";
    }

    return 'https://wa.me/' . $restaurante['whatsapp'] . '?text=' . rawurlencode($msg);
}