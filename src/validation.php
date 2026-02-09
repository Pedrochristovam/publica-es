<?php
declare(strict_types=1);

const POST_TYPES = ['knowledge', 'sector_update', 'next_visit', 'quick_solution'];
const CATEGORIES = ['Automação', 'Análise de Dados', 'Criação de Conteúdo', 'Atendimento', 'Produtividade', 'Outros'];
const PROFESSIONALS = ['IVAN', 'PEDRO', 'CARLOS'];

function validate_post_input(array $data, bool $isUpdate = false): array
{
    $errors = [];

    $title = trim($data['title'] ?? '');
    $description = trim($data['description'] ?? '');
    $postType = $data['post_type'] ?? '';
    $category = $data['category'] ?? '';
    $sector = trim($data['sector'] ?? '');
    $assigned = $data['assigned_professional'] ?? null;

    if ($title === '') {
        $errors['title'] = 'Título é obrigatório.';
    }

    if ($description === '') {
        $errors['description'] = 'Descrição é obrigatória.';
    }

    if (!in_array($postType, POST_TYPES, true)) {
        $errors['post_type'] = 'Tipo de post inválido.';
    }

    if (!in_array($category, CATEGORIES, true)) {
        $errors['category'] = 'Categoria inválida.';
    }

    if (in_array($postType, ['sector_update', 'next_visit'], true) && $sector === '') {
        $errors['sector'] = 'Setor é obrigatório para este tipo.';
    }

    if ($category === 'Atendimento' && ($assigned === null || $assigned === '')) {
        $errors['assigned_professional'] = 'Profissional é obrigatório para Atendimento.';
    }

    if ($assigned !== null && $assigned !== '' && !in_array($assigned, PROFESSIONALS, true)) {
        $errors['assigned_professional'] = 'Profissional inválido.';
    }

    return $errors;
}

function normalize_post_flags(array $data): array
{
    $postType = $data['post_type'] ?? '';
    $data['is_urgent'] = $postType === 'next_visit' ? 1 : (int) ($data['is_urgent'] ?? 0);
    $data['is_pinned'] = $postType === 'quick_solution' ? 1 : (int) ($data['is_pinned'] ?? 0);
    return $data;
}

function validate_comment_input(array $data): array
{
    $errors = [];
    $content = trim($data['content'] ?? '');
    if ($content === '') {
        $errors['content'] = 'Comentário é obrigatório.';
    }
    return $errors;
}
