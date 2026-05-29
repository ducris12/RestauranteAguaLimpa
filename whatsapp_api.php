<?php
// Configuração opcional para automação real via WhatsApp Cloud API.
// 1) Crie um app no Meta Developers e configure o WhatsApp Cloud API.
// 2) Preencha as constantes abaixo.
// 3) Chame enviarWhatsAppAutomatico($telefone, $mensagem) nos pontos desejados.

define('WHATSAPP_TOKEN', '');
define('WHATSAPP_PHONE_NUMBER_ID', '');

function enviarWhatsAppAutomatico(string $telefone, string $mensagem): bool {
    if (WHATSAPP_TOKEN === '' || WHATSAPP_PHONE_NUMBER_ID === '') return false;
    $tel = preg_replace('/\D/', '', $telefone);
    if (strlen($tel) <= 11) $tel = '55' . $tel;
    $url = 'https://graph.facebook.com/v19.0/' . WHATSAPP_PHONE_NUMBER_ID . '/messages';
    $payload = [
        'messaging_product' => 'whatsapp',
        'to' => $tel,
        'type' => 'text',
        'text' => ['preview_url' => true, 'body' => $mensagem],
    ];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . WHATSAPP_TOKEN, 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 12,
    ]);
    curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $code >= 200 && $code < 300;
}
