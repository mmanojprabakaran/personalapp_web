CREATE TABLE IF NOT EXISTS credential_phone_numbers (
  id int(11) NOT NULL AUTO_INCREMENT,
  credential_id int(11) NOT NULL,
  phone_number varchar(20) NOT NULL,
  created_at timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id),
  KEY credential_id (credential_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS document_phone_numbers (
  id int(11) NOT NULL AUTO_INCREMENT,
  document_id int(11) NOT NULL,
  phone_number varchar(20) NOT NULL,
  created_at timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id),
  KEY document_id (document_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS document_urls (
  id int(11) NOT NULL AUTO_INCREMENT,
  document_id int(11) NOT NULL,
  url varchar(500) NOT NULL,
  created_at timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id),
  KEY document_id (document_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
