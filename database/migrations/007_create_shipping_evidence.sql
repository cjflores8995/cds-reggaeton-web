CREATE TABLE IF NOT EXISTS rer_shipping_evidence (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 city VARCHAR(100) NOT NULL DEFAULT '',
 carrier VARCHAR(40) NOT NULL DEFAULT 'Servientrega',
 shipping_date DATE NULL,
 status VARCHAR(32) NOT NULL DEFAULT 'documented',
 description VARCHAR(500) NOT NULL DEFAULT '',
 is_published TINYINT(1) NOT NULL DEFAULT 0,
 is_featured TINYINT(1) NOT NULL DEFAULT 0,
 display_order INT NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_shipping_public (is_published,display_order,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS rer_shipping_image (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 evidence_id INT UNSIGNED NOT NULL,
 image_data MEDIUMBLOB NOT NULL,
 thumbnail_data MEDIUMBLOB NOT NULL,
 display_order INT NOT NULL DEFAULT 0,
 CONSTRAINT fk_rer_shipping_image FOREIGN KEY (evidence_id) REFERENCES rer_shipping_evidence(id) ON DELETE CASCADE,
 INDEX idx_rer_shipping_image (evidence_id,display_order,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
