DROP TABLE users;
INSERT INTO users (pseudo, email, role, password, date_creation, bio) VALUES
    ('alice', 'alice@example.com', 'guest',  '$2y$12$9GTcilk4HrLh6gajfzRHy.Vi7aSPkKt8DCHFN/c0.5erlUzkMN5uK', '2026-12-08', NULL),
    ('bob',   'bob@example.com',   'artist', '$2y$12$9GTcilk4HrLh6gajfzRHy.Vi7aSPkKt8DCHFN/c0.5erlUzkMN5uK', '2026-12-08', 'Guitariste à Lausanne'),
    ('admin', 'admin@example.com', 'admin',  '$2y$12$9GTcilk4HrLh6gajfzRHy.Vi7aSPkKt8DCHFN/c0.5erlUzkMN5uK', '2026-12-08', NULL);

INSERT INTO events (id_role, titre, description, date_evenement, ville, lieu) VALUES
    (2, 'Concert acoustique', 'Soirée guitare et voix', '2026-11-20', 'Lausanne', 'Café du Grütli'),
    (2, 'Jam session',        'Scène ouverte',          '2026-12-05', 'Yverdon-les-Bains', 'Salle Cinétoile');

INSERT INTO favorites (user_id, event_id) VALUES
    (1, 1),
    (1, 2);

INSERT INTO comments (user_id, event_id, content) VALUES
    (1, 1, 'Hâte de y être !'),
    (1, 2, 'Super idée, je viens.');

DELETE FROM users WHERE pseudo LIKE 'demo%';
