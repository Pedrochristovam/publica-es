-- Usuários de exemplo (senha padrão: password123)
INSERT INTO users (full_name, email, password_hash, role)
VALUES
  ('Admin IA', 'admin@example.com', '$2y$10$Bkrz97g3gPzVhDK/GHo3x.3WcbQOya..j7rtG7I2qh2Ut1/4EdSV6', 'admin'),
  ('Ana Silva', 'ana@example.com', '$2y$10$Bkrz97g3gPzVhDK/GHo3x.3WcbQOya..j7rtG7I2qh2Ut1/4EdSV6', 'user'),
  ('Bruno Costa', 'bruno@example.com', '$2y$10$Bkrz97g3gPzVhDK/GHo3x.3WcbQOya..j7rtG7I2qh2Ut1/4EdSV6', 'user')
ON DUPLICATE KEY UPDATE email=email;

-- Posts de exemplo
INSERT INTO posts
  (post_type, title, description, sector, process_status, image_url, link, category, assigned_professional, is_urgent, is_pinned, author_name, author_email, user_id)
VALUES
  ('knowledge', 'Prompt para resumo rápido', 'Use este prompt no Claude para gerar resumos executivos em 5 linhas.', NULL, NULL, NULL, 'https://claude.ai', 'Produtividade', NULL, 0, 0, 'Ana Silva', 'ana@example.com', 2),
  ('sector_update', 'Avanço no setor financeiro', 'Implementamos automação de reconciliação com 95% de acurácia.', 'Financeiro', 'Em testes', NULL, NULL, 'Automação', NULL, 0, 0, 'Bruno Costa', 'bruno@example.com', 3),
  ('next_visit', 'Visita ao time de Suporte', 'Preparar demo de automação de tickets na próxima visita.', 'Suporte', 'Agendado', NULL, NULL, 'Atendimento', 'IVAN', 1, 0, 'Ana Silva', 'ana@example.com', 2),
  ('quick_solution', 'Script rápido de limpeza', 'Use este script para limpar logs antigos em produção.', NULL, NULL, NULL, 'https://gist.github.com', 'Produtividade', NULL, 0, 1, 'Admin IA', 'admin@example.com', 1)
ON DUPLICATE KEY UPDATE title=title;

-- Comentários de exemplo
INSERT INTO comments (post_id, content, author_name, author_email, user_id)
VALUES
  (1, 'Funciona bem, testei hoje cedo.', 'Bruno Costa', 'bruno@example.com', 3),
  (2, 'Excelente avanço, parabéns ao time!', 'Ana Silva', 'ana@example.com', 2)
ON DUPLICATE KEY UPDATE content=content;
