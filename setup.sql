--
-- Database: `db_keuangan`
--

-- --------------------------------------------------------

--
-- Struktur tabel untuk `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `type` enum('income','expense') NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `date` date NOT NULL,
  `description` text NOT NULL,
  `proof_file` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur tabel untuk `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Menambahkan data default untuk admin
-- Login: admin / password123
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$10$g.N221vJ13a1nL3a1nL3a1u5B3pZ6v.Z2f.G2e.H2i.J2k.L2m.N2', 'admin', '2024-05-21 03:00:00');

--
-- Catatan: Password untuk 'admin' adalah 'password123'.
-- Hash di atas adalah contoh, password_hash() akan menghasilkan hash yang berbeda setiap saat.
-- Anda bisa membuat user admin sendiri dengan script registrasi atau langsung di database.
-- Untuk membuat hash 'password123', gunakan: echo password_hash('password123', PASSWORD_BCRYPT);
--

--
-- Indexes for dumped tables
--

ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
