CREATE TABLE IF NOT EXISTS jobs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    area VARCHAR(40) NOT NULL,
    title JSON NOT NULL,
    requirements JSON NOT NULL,
    contract_type JSON NOT NULL,
    location VARCHAR(180) NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'open',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_jobs_status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quotes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    reference VARCHAR(32) NULL,
    name VARCHAR(160) NOT NULL,
    company VARCHAR(200) NOT NULL DEFAULT '',
    email VARCHAR(254) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    services JSON NOT NULL,
    message TEXT NOT NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'new',
    notification_status VARCHAR(16) NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_quotes_reference (reference),
    KEY idx_quotes_status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS applications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    application_number VARCHAR(32) NULL,
    job_id BIGINT UNSIGNED NULL,
    role_title VARCHAR(200) NOT NULL,
    name VARCHAR(160) NOT NULL,
    identity_document VARCHAR(60) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    city VARCHAR(120) NOT NULL,
    experience_years TINYINT UNSIGNED NOT NULL,
    uniform_size VARCHAR(2) NOT NULL,
    cv_filename VARCHAR(255) NOT NULL,
    cv_data LONGBLOB NOT NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'new',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_applications_number (application_number),
    KEY idx_applications_status_created (status, created_at),
    KEY idx_applications_job_id (job_id),
    CONSTRAINT fk_applications_job FOREIGN KEY (job_id) REFERENCES jobs (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    entity_type VARCHAR(24) NOT NULL,
    entity_id BIGINT UNSIGNED NOT NULL,
    action VARCHAR(32) NOT NULL,
    actor VARCHAR(80) NOT NULL,
    details JSON NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_audit_entity (entity_type, entity_id, id),
    KEY idx_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS portfolio_projects (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    category VARCHAR(40) NOT NULL,
    status VARCHAR(24) NOT NULL,
    location VARCHAR(180) NOT NULL,
    area JSON NOT NULL,
    norm JSON NOT NULL,
    year SMALLINT UNSIGNED NOT NULL,
    title JSON NOT NULL,
    short_description JSON NOT NULL,
    scope JSON NOT NULL,
    visibility VARCHAR(16) NOT NULL DEFAULT 'published',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_portfolio_visibility_created (visibility, created_at),
    KEY idx_portfolio_category_status (category, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO jobs (id, area, title, requirements, contract_type, location, status) VALUES
(101, 'Acabados',
 JSON_OBJECT('es', 'Oficial de Drywall y Cielos Rasos', 'en', 'Drywall & Ceiling Installer', 'pt', 'Oficial de Drywall e Forros', 'fr', 'Plaquiste / Monteur Faux Plafonds'),
 JSON_OBJECT('es', 'Experiencia mínima de 2 años en armado de estructura galvanizada, emplacado, masillado de juntas y cajillos. Curso de alturas vigente.', 'en', 'Minimum 2 years of experience in metal framing, board hanging, joint taping, and bulkheads. Valid working-at-heights certificate.', 'pt', 'Experiência mínima de 2 anos em estrutura galvanizada, emplacamento e tratamento de juntas. Curso de altura vigente.', 'fr', 'Minimum 2 ans d’expérience en ossature métallique, pose de plaques et bandes à joints. Habilitation hauteur valide.'),
 JSON_OBJECT('es', 'Obra / Labor', 'en', 'Project-based', 'pt', 'Por Obra', 'fr', 'Contrat de chantier'), 'Santa Marta, Magdalena', 'open'),
(102, 'Acabados',
 JSON_OBJECT('es', 'Pintor Arquitectónico y Estucador', 'en', 'Architectural Painter & Plasterer', 'pt', 'Pintor Arquitetônico e Estucador', 'fr', 'Peintre en Bâtiment et Enduiseur'),
 JSON_OBJECT('es', 'Dominio de estuco plástico, lijado fino, pintura interior/exterior sin salpicaduras y manejo de equipo airless.', 'en', 'Skilled in skim coating, fine sanding, clean interior/exterior painting, and airless sprayer operation.', 'pt', 'Domínio de massa corrida, lixamento fino, pintura interna/externa limpa e operação de equipamento airless.', 'fr', 'Maîtrise des enduits de lissage, ponçage fin, peinture intérieure/extérieure soignée et pistolet airless.'),
 JSON_OBJECT('es', 'Obra / Labor', 'en', 'Project-based', 'pt', 'Por Obra', 'fr', 'Contrat de chantier'), 'Santa Marta / Barranquilla', 'open'),
(103, 'Eléctricas',
 JSON_OBJECT('es', 'Técnico Electricista Residencial y Comercial (CONTE)', 'en', 'Residential & Commercial Electrician', 'pt', 'Técnico Eletricista Residencial e Comercial', 'fr', 'Électricien Résidentiel et Tertiaire'),
 JSON_OBJECT('es', 'Matrícula profesional CONTE vigente, lectura de planos eléctricos, armado de tableros, iluminación LED y cumplimiento RETIE.', 'en', 'Active electrical license, blueprint reading, panelboard wiring, LED lighting installation, and RETIE compliance.', 'pt', 'Registro profissional ativo, leitura de projetos elétricos, montagem de quadros e iluminação LED.', 'fr', 'Habilitation électrique valide, lecture de schémas, câblage de tableaux et éclairage LED.'),
 JSON_OBJECT('es', 'Término Fijo', 'en', 'Fixed-term', 'pt', 'Prazo Determinado', 'fr', 'CDD'), 'Santa Marta, Magdalena', 'open'),
(104, 'Limpieza',
 JSON_OBJECT('es', 'Especialista en Limpieza Profunda de Obra Final', 'en', 'Post-Construction Fine Cleaning Specialist', 'pt', 'Especialista em Limpeza Profunda Pós-Obra', 'fr', 'Agent Spécialisé Nettoyage Fin de Chantier'),
 JSON_OBJECT('es', 'Experiencia en aseo fino para entrega de apartamentos, locales y oficinas; manejo seguro de productos neutros en porcelanatos y vidrios.', 'en', 'Experience in handover cleaning for apartments, retail stores, and offices; safe handling of neutral cleaners on tile and glass.', 'pt', 'Experiência em limpeza fina para entrega de imóveis; uso seguro de produtos neutros em porcelanatos e vidros.', 'fr', 'Expérience en nettoyage de livraison de logements et bureaux ; maîtrise des produits neutres sur carrelage et vitres.'),
 JSON_OBJECT('es', 'Obra / Labor', 'en', 'Project-based', 'pt', 'Por Obra', 'fr', 'Contrat de chantier'), 'Santa Marta / Ciénaga', 'open')
ON DUPLICATE KEY UPDATE id = VALUES(id);

INSERT INTO portfolio_projects
(id, category, status, location, area, norm, year, title, short_description, scope, visibility)
VALUES
(1, 'Drywall', 'Finalizada', 'Santa Marta, Magdalena',
 JSON_OBJECT('es','1.450 m² · Cielos y muros','en','1,450 m² · Ceilings and walls','pt','1.450 m² · Forros e paredes','fr','1 450 m² · Plafonds et cloisons'),
 JSON_OBJECT('es','NTC / ASTM C1396','en','NTC / ASTM C1396','pt','NTC / ASTM C1396','fr','NTC / ASTM C1396'), 2026,
 JSON_OBJECT('es','Adecuación de Oficinas Corporativas y Salas de Juntas','en','Corporate Offices & Boardroom Drywall Fit-Out','pt','Adequação de Escritórios Corporativos em Drywall','fr','Aménagement de Bureaux Corporatifs en Drywall'),
 JSON_OBJECT('es','Muros divisorios acústicos con lana mineral, cielos rasos continuos y cajillos perimetrales LED.','en','Acoustic partition walls with mineral wool, seamless ceilings, and perimeter LED coves.','pt','Paredes divisórias acústicas com lã mineral, forros contínuos e sancas LED.','fr','Cloisons acoustiques avec laine minérale, plafonds continus et gorges LED.'),
 JSON_OBJECT('es','Estructura galvanizada calibre 26, doble placa de yeso con aislamiento acústico, tratamiento de juntas nivel 5 y foseados arquitectónicos listos para pintura.','en','26-gauge galvanized framing, double gypsum board with acoustic insulation, level-5 joint finishing, and architectural shadow reveals.','pt','Estrutura galvanizada, placa dupla com isolamento acústico, tratamento de juntas nível 5 e tabicas arquitetônicas.','fr','Ossature galvanisée, double plaque avec isolation acoustique, finition de joints niveau 5 et joints creux.'), 'published'),
(2, 'Pintura', 'En ejecución', 'Barranquilla, Atlántico',
 JSON_OBJECT('es','3.200 m² · Fachada e interior','en','3,200 m² · Facade and interior','pt','3.200 m² · Fachada e interior','fr','3 200 m² · Façade et intérieur'),
 JSON_OBJECT('es','NTC 1335 / HSEQ Alturas','en','NTC 1335 / HSEQ Working at Heights','pt','NTC 1335 / HSEQ Trabalho em Altura','fr','NTC 1335 / HSEQ Travail en Hauteur'), 2026,
 JSON_OBJECT('es','Estuco Pulido y Pintura Arquitectónica Torre Empresarial','en','Skim Coating & Architectural Painting Business Tower','pt','Massa Corrida e Pintura Arquitetônica Torre Empresarial','fr','Enduit Lissé et Peinture Architecturale Tour d’Affaires'),
 JSON_OBJECT('es','Acabado liso tipo espejo en áreas comunes y recubrimiento acrílico elastomérico en fachada.','en','Mirror-smooth finish in common areas and elastomeric acrylic coating on exterior facades.','pt','Acabamento liso em áreas comuns e revestimento acrílico elastomérico na fachada.','fr','Finition lisse miroir dans les parties communes et revêtement acrylique en façade.'),
 JSON_OBJECT('es','Preparación mecánica de muros, aplicación de estuco plástico de alto cubrimiento, lijado con aspiración y pintura vinil-acrílica lavable.','en','Mechanical wall prep, high-build skim coat, vacuum-assisted sanding, and washable vinyl-acrylic paint.','pt','Preparação mecânica, aplicação de massa plástica, lixamento com aspiração e tinta acrílica lavável.','fr','Préparation mécanique, enduit plastique haute couvrance, ponçage aspiré et peinture lessivable.'), 'published'),
(3, 'Eléctricas', 'Finalizada', 'Santa Marta, Magdalena',
 JSON_OBJECT('es','850 m² · Local comercial','en','850 m² · Retail store','pt','850 m² · Loja comercial','fr','850 m² · Commerce'),
 JSON_OBJECT('es','RETIE / NTC 2050','en','RETIE / NTC 2050','pt','RETIE / NTC 2050','fr','RETIE / NTC 2050'), 2025,
 JSON_OBJECT('es','Red Eléctrica Regulada e Iluminación Comercial Retail','en','Regulated Electrical Network & Retail LED Lighting','pt','Rede Elétrica Regulada e Iluminação Comercial LED','fr','Réseau Électrique Régulé et Éclairage LED Commercial'),
 JSON_OBJECT('es','Tablero trifásico, circuitos dedicados, rieles magnéticos LED y certificación bajo norma RETIE.','en','Three-phase panelboard, dedicated circuits, magnetic LED tracks, and RETIE compliance certification.','pt','Quadro trifásico, circuitos dedicados, trilhos magnéticos LED e certificação normativa.','fr','Tableau triphasé, circuits dédiés, rails magnétiques LED et mise en conformité.'),
 JSON_OBJECT('es','Canalización EMT a la vista pintada al horno, cableado libre de halógenos, protecciones termomagnéticas, luminarias lineales y pruebas de aislamiento.','en','Exposed powder-coated EMT conduit, halogen-free wiring, thermal-magnetic breakers, linear luminaires, and insulation testing.','pt','Eletrodutos EMT aparentes, cabeamento livre de halogênio, disjuntores, luminárias lineares e testes.','fr','Conduits EMT apparents, câblage sans halogène, protections magnétothermiques et luminaires linéaires.'), 'published'),
(4, 'Limpieza', 'Finalizada', 'Ciénaga, Magdalena',
 JSON_OBJECT('es','2.400 m² · Entrega final','en','2,400 m² · Final handover','pt','2.400 m² · Entrega final','fr','2 400 m² · Livraison finale'),
 JSON_OBJECT('es','Protocolo Aseo Fino','en','Fine Cleaning Protocol','pt','Protocolo de Limpeza Fina','fr','Protocole de Nettoyage Fin'), 2026,
 JSON_OBJECT('es','Limpieza Profunda Post-Obra Conjunto Residencial y Club House','en','Post-Construction Deep Cleaning Residential Club House','pt','Limpeza Profunda Pós-Obra Condomínio e Club House','fr','Nettoyage Approfondi Fin de Chantier Résidence'),
 JSON_OBJECT('es','Desmanchado de porcelanatos, limpieza de ventanería piso-techo y desinfección para entrega a propietarios.','en','Porcelain tile stain removal, floor-to-ceiling window detailing, and sanitization for owner handover.','pt','Remoção de manchas em porcelanato, limpeza de vidros piso-teto e desinfecção para entrega.','fr','Détachage de grès cérame, nettoyage de baies vitrées et désinfection avant livraison.'),
 JSON_OBJECT('es','Aspirado HEPA de polvo fino en cielos y carpinterías, limpieza química neutra de pisos, desincrustación de griferías y vidrios sin rayones.','en','HEPA fine-dust vacuuming on ceilings and millwork, neutral-pH floor cleaning, fixture detailing, and scratch-free glass care.','pt','Aspiração HEPA de poeira fina, limpeza química neutra de pisos, polimento de metais e vidros.','fr','Aspiration HEPA des poussières fines, nettoyage neutre des sols, robinetterie et vitrerie sans rayure.'), 'published'),
(5, 'Drywall', 'En ejecución', 'Santa Marta, Magdalena',
 JSON_OBJECT('es','1.100 m² · Clínica / Consultorios','en','1,100 m² · Clinic / Medical offices','pt','1.100 m² · Clínica / Consultórios','fr','1 100 m² · Clinique / Cabinets médicaux'),
 JSON_OBJECT('es','NTC / RH Antihumedad','en','NTC / Moisture-Resistant','pt','NTC / Resistente à Umidade','fr','NTC / Résistant à l’Humidité'), 2026,
 JSON_OBJECT('es','Divisiones en Drywall RH y Cielos Rasos para Centro Médico','en','Moisture-Resistant Drywall Partitions & Ceilings Medical Center','pt','Divisórias em Drywall RU e Forros Centro Médico','fr','Cloisons Drywall Hydrofuges et Plafonds Centre Médical'),
 JSON_OBJECT('es','Consultorios médicos con placas resistentes a humedad, refuerzos internos y curvas arquitectónicas.','en','Medical suites with moisture-resistant boards, internal backing plates, and curved bulkheads.','pt','Consultórios médicos com placas resistentes à umidade, reforços internos e sancas curvas.','fr','Cabinets médicaux avec plaques hydrofuges, renforts intégrés et retombées courbes.'),
 JSON_OBJECT('es','Suministro e instalación de placa RH verde, refuerzos en madera/lámina para equipos médicos, sellos acústicos perimetrales y acabado liso.','en','Supply and installation of green RH boards, structural backing for medical equipment, perimeter acoustic seals, and smooth finish.','pt','Fornecimento e instalação de placa verde RU, reforços estruturais, vedação acústica e acabamento liso.','fr','Fourniture et pose de plaques hydrofuges, renforts pour équipements médicaux et joints acoustiques.'), 'published'),
(6, 'Pintura', 'Finalizada', 'Ciénaga, Magdalena',
 JSON_OBJECT('es','1.600 m² · Bodega y oficinas','en','1,600 m² · Warehouse and offices','pt','1.600 m² · Galpão e escritórios','fr','1 600 m² · Entrepôt et bureaux'),
 JSON_OBJECT('es','Epóxico / Acrílico','en','Epoxy / Acrylic','pt','Epóxi / Acrílico','fr','Époxy / Acrylique'), 2025,
 JSON_OBJECT('es','Pintura Epóxica de Pisos y Demarcación Industrial','en','Epoxy Floor Coating & Industrial Safety Markings','pt','Pintura Epóxi de Pisos e Demarcação Industrial','fr','Peinture Époxy de Sols et Marquage Industriel'),
 JSON_OBJECT('es','Recubrimiento epóxico de alto tráfico, señalización de senderos peatonales y pintura de estructura.','en','High-traffic epoxy coating, pedestrian walkway markings, and structural steel painting.','pt','Revestimento epóxi de alto tráfego, demarcação de faixas e pintura de estrutura metálica.','fr','Revêtement époxy grand passage, marquage au sol et peinture de charpente métallique.'),
 JSON_OBJECT('es','Desbaste y apertura de poro en concreto, imprimante epóxico, dos manos de poliuretano de alta resistencia y demarcación amarilla reglamentaria.','en','Concrete diamond grinding, epoxy primer, two coats of heavy-duty polyurethane, and safety-yellow striping.','pt','Preparação do concreto, primer epóxi, duas demãos de poliuretano de alta resistência e demarcação.','fr','Préparation mécanique du béton, primaire époxy, deux couches polyuréthane et marquage jaune.'), 'published')
ON DUPLICATE KEY UPDATE id = VALUES(id);
