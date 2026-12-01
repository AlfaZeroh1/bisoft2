-- Bisoft Systems CMS — schema + starter content
-- MySQL 5.7+ / MariaDB 10.3+, utf8mb4

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS users, settings, services, projects, posts, team, testimonials,
  pricing, faqs, stats, pages, messages, subscribers;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','editor') NOT NULL DEFAULT 'admin',
  last_login DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
  `key` VARCHAR(80) PRIMARY KEY,
  `value` MEDIUMTEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  slug VARCHAR(180) NOT NULL UNIQUE,
  icon VARCHAR(60) NOT NULL DEFAULT 'ri-code-s-slash-line',
  excerpt VARCHAR(400) NULL,
  body MEDIUMTEXT NULL,
  features TEXT NULL,
  image VARCHAR(255) NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE projects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  slug VARCHAR(180) NOT NULL UNIQUE,
  client VARCHAR(160) NULL,
  category VARCHAR(80) NULL,
  excerpt VARCHAR(400) NULL,
  body MEDIUMTEXT NULL,
  tech_stack VARCHAR(400) NULL,
  url VARCHAR(255) NULL,
  image VARCHAR(255) NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  category VARCHAR(80) NULL,
  excerpt VARCHAR(500) NULL,
  body MEDIUMTEXT NULL,
  image VARCHAR(255) NULL,
  author VARCHAR(120) NULL,
  status TINYINT(1) NOT NULL DEFAULT 1,
  published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX (status, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE team (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  role VARCHAR(120) NULL,
  bio VARCHAR(500) NULL,
  photo VARCHAR(255) NULL,
  linkedin VARCHAR(255) NULL,
  twitter VARCHAR(255) NULL,
  github VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE testimonials (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  role VARCHAR(120) NULL,
  company VARCHAR(120) NULL,
  quote TEXT NOT NULL,
  photo VARCHAR(255) NULL,
  rating TINYINT NOT NULL DEFAULT 5,
  sort_order INT NOT NULL DEFAULT 0,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pricing (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  price VARCHAR(60) NOT NULL,
  period VARCHAR(60) NULL,
  description VARCHAR(300) NULL,
  features TEXT NULL,
  cta_label VARCHAR(60) NULL DEFAULT 'Start a project',
  is_popular TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE faqs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question VARCHAR(300) NOT NULL,
  answer TEXT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE stats (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  label VARCHAR(120) NOT NULL,
  value INT NOT NULL DEFAULT 0,
  suffix VARCHAR(10) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  body MEDIUMTEXT NULL,
  meta_description VARCHAR(300) NULL,
  show_in_footer TINYINT(1) NOT NULL DEFAULT 1,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(40) NULL,
  service VARCHAR(160) NULL,
  budget VARCHAR(60) NULL,
  message TEXT NOT NULL,
  ip VARCHAR(45) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (is_read, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE subscribers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------------
-- Starter content
-- ------------------------------------------------------------------

INSERT INTO settings (`key`, `value`) VALUES
('site_name', 'Bisoft Systems'),
('site_tagline', 'Software engineering & data intelligence'),
('meta_description', 'Bisoft Systems Limited builds custom software, ERP/CRM platforms, data analytics pipelines and secure infrastructure for businesses in Kenya and the US.'),
('hero_eyebrow', 'Software · Data · Infrastructure'),
('hero_title', 'We engineer software that *thinks in data*.'),
('hero_rotating', 'ERP platforms,Data pipelines,Web applications,Mobile apps,BI dashboards,Secure networks'),
('hero_subtitle', 'Bisoft Systems designs, builds and runs custom software, analytics and infrastructure for ambitious organisations — from Ruiru to Virginia.'),
('about_title', 'A decade of shipping systems that *just work*.'),
('about_body', '<p>Bisoft Systems Limited is a premier ICT company with a presence in Kenya and Virginia. Our mission is to deliver stable, easy-to-use and affordable custom software tailored to the unique needs of each client.</p><p>We combine product engineering, data science and hands-on infrastructure work, so the same team that designs your platform can also wire your office, secure your network and turn your raw data into decisions.</p>'),
('mission', 'Deliver stable, easy-to-use and affordable software that gives every client an unfair advantage.'),
('vision', 'To be East Africa''s most trusted engineering partner for data-driven organisations.'),
('tech_stack', 'PHP,Laravel,Python,Pandas,Power BI,MySQL,PostgreSQL,React,Vue,Flutter,Node.js,Docker,AWS,Linux,TensorFlow,Tableau'),
('phone', '+254 721 553 135'),
('email', 'bisoftsystemsltd@gmail.com'),
('address', 'Thika Road, Ruiru, Kenya'),
('offices', 'Ruiru, KE · Virginia, US'),
('hours', 'Mon – Sat · 08:00 – 18:00 EAT'),
('map_embed', 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3989.011948250082!2d36.92428857874625!3d-1.1519566324718002!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x182f39bf82d514ab%3A0x8b5a33291288285c!2sruiru%20town!5e0!3m2!1sen!2ske!4v1722896087126!5m2!1sen!2ske'),
('whatsapp', '254721553135'),
('social_linkedin', '#'),
('social_twitter', '#'),
('social_facebook', '#'),
('social_instagram', '#'),
('social_github', '#'),
('cta_title', 'Have a system in mind? Let''s *build it*.'),
('cta_body', 'Tell us what you are building. We reply within 24 hours with a plan, a timeline and a transparent quote.'),
('footer_about', 'Custom software, data analytics and secure infrastructure — engineered in Kenya, deployed anywhere.'),
('notify_email', 'bisoftsystemsltd@gmail.com');

INSERT INTO services (title, slug, icon, excerpt, body, features, is_featured, sort_order) VALUES
('Custom Software Development', 'custom-software-development', 'ri-code-box-line',
 'Bespoke web, desktop and cloud software engineered around the way your business actually works.',
 '<p>We design and build bespoke software that removes friction from your operations. From discovery workshops to production deployment, our engineers own the full lifecycle — architecture, UX, code, testing and support.</p><h3>How we work</h3><p>Short iterations, weekly demos and a staging environment you can click through from week one. You always know where your project stands.</p>',
 'Requirements & solution architecture
API-first, scalable back-ends
Automated testing & CI/CD
Ongoing maintenance & SLAs', 1, 1),
('Data Analytics & BI', 'data-analytics', 'ri-bar-chart-box-line',
 'Turn scattered spreadsheets and databases into live dashboards, forecasts and decisions.',
 '<p>We build data pipelines that clean, unify and model your data, then surface it through dashboards your team will actually use. Need to look ahead? Our predictive models forecast demand, churn and cash flow.</p>',
 'Data cleaning & warehousing
Interactive dashboards (Power BI, custom)
Predictive & statistical modelling
Automated reporting', 1, 2),
('ERP, CRM & Management Systems', 'erp-crm-systems', 'ri-stack-line',
 'Modular platforms for schools, hospitals, property managers and enterprises.',
 '<p>Our modular management platforms digitise the core of your organisation: finance, inventory, HR, students, patients, tenants and customers — all in one secure system.</p>',
 'School management systems
Hospital management systems
Property management systems
Custom ERP & CRM modules', 1, 3),
('Web & Mobile Apps', 'web-mobile-apps', 'ri-smartphone-line',
 'Fast, beautiful websites and cross-platform apps that convert visitors into customers.',
 '<p>From company portfolios to complex SaaS products and Android/iOS apps, we ship polished digital products with SEO, performance and accessibility built in.</p>',
 'Responsive websites with CMS
Android & iOS apps (Flutter)
E-commerce & payments (M-Pesa, Stripe)
SEO & performance tuning', 1, 4),
('Cyber Security', 'cyber-security', 'ri-shield-keyhole-line',
 'Audits, hardening and monitoring that keep your systems and data out of the headlines.',
 '<p>We assess, harden and monitor your infrastructure — from firewalls and access control to secure coding reviews and staff awareness training.</p>',
 'Vulnerability assessments
Firewall & endpoint hardening
Backup & disaster recovery
Security awareness training', 0, 5),
('Networking, CCTV & IT Support', 'networking-cctv-support', 'ri-router-line',
 'Structured cabling, Wi-Fi, CCTV and responsive support for offices of every size.',
 '<p>Our technicians design and install reliable networks and surveillance systems, then keep them running with proactive support.</p>',
 'Structured cabling & Wi-Fi
CCTV design & installation
Server & cloud setup
24/7 remote support', 0, 6);

INSERT INTO projects (title, slug, client, category, excerpt, body, tech_stack, is_featured, sort_order) VALUES
('EduCore School ERP', 'educore-school-erp', 'Private school network', 'ERP',
 'A multi-campus school management platform handling admissions, fees, exams and parent communication.',
 '<p>EduCore replaced five disconnected tools with one platform. Fee collection is reconciled automatically with M-Pesa, and parents receive results by SMS the moment they are approved.</p>',
 'PHP,MySQL,M-Pesa API,SMS Gateway', 1, 1),
('MediTrack Hospital System', 'meditrack-hospital-system', 'HealthPlus', 'Healthcare',
 'Patient records, pharmacy, lab and billing unified for a busy outpatient hospital.',
 '<p>MediTrack cut patient waiting time by streamlining triage, lab requests and billing into a single flow with role-based access.</p>',
 'Laravel,Vue,MySQL,Docker', 1, 2),
('RetailPulse Analytics', 'retailpulse-analytics', 'Regional retailer', 'Data Analytics',
 'Sales forecasting and live dashboards across 14 branches.',
 '<p>We built a nightly data pipeline and a forecasting model that predicts stock demand per branch, reducing stock-outs significantly.</p>',
 'Python,Pandas,Power BI,PostgreSQL', 1, 3),
('Nyumba Property Manager', 'nyumba-property-manager', 'RealEstatePro', 'SaaS',
 'Tenant, lease and rent management with automated reminders and owner statements.',
 '<p>Landlords see occupancy, arrears and maintenance tickets in real time while tenants pay via M-Pesa and get instant receipts.</p>',
 'PHP,MySQL,Flutter,M-Pesa API', 0, 4);

INSERT INTO posts (title, slug, category, excerpt, body, author, published_at) VALUES
('Why your business needs a single source of truth', 'single-source-of-truth', 'Data',
 'Scattered spreadsheets cost more than you think. Here is how a unified data layer pays for itself.',
 '<p>Most organisations we meet run on a patchwork of spreadsheets, legacy apps and WhatsApp groups. Each tool works on its own, but together they create conflicting numbers and slow decisions.</p><h3>The fix</h3><p>A single source of truth — one governed data store that every report and dashboard reads from. It starts small: pick the three metrics leadership argues about most, and model them properly.</p>',
 'Bisoft Team', NOW() - INTERVAL 3 DAY),
('Choosing between custom software and off-the-shelf', 'custom-vs-off-the-shelf', 'Engineering',
 'A practical framework to decide when to build, when to buy, and when to do both.',
 '<p>Off-the-shelf software is fast to start but forces your process to fit its assumptions. Custom software fits like a glove but needs investment. The right answer depends on how differentiating the process is.</p>',
 'Bisoft Team', NOW() - INTERVAL 12 DAY),
('5 security basics every SME should have in place', 'security-basics-for-smes', 'Security',
 'Backups, MFA, patching, least privilege and training — the five controls that stop most attacks.',
 '<p>You do not need an enterprise budget to be secure. Five fundamentals stop the vast majority of attacks we see in the field.</p>',
 'Bisoft Team', NOW() - INTERVAL 25 DAY);

INSERT INTO team (name, role, bio, sort_order) VALUES
('Douglas Mungai', 'CEO & Director', 'Leads strategy and client partnerships with a decade of experience delivering enterprise systems.', 1),
('Sylvia Akinyi', 'HR Manager', 'Builds the culture and the team behind every Bisoft project.', 2),
('Alphaxard Mwangi', 'Software Engineer', 'Full-stack engineer focused on scalable back-ends and clean, tested code.', 3);

INSERT INTO testimonials (name, role, company, quote, sort_order) VALUES
('Jane Muriuki', 'CEO', 'TechCorp', 'Bisoft Systems transformed our website into a sleek, user-friendly platform. Their team is highly professional and delivered exactly what we needed.', 1),
('John Mormont', 'Manager', 'HealthPlus', 'The custom ERP solution provided by Bisoft Systems has greatly improved our hospital''s operational efficiency. Highly recommend their services!', 2),
('Michael Brown', 'Owner', 'RealEstatePro', 'Their property management system has streamlined our processes and enhanced our productivity. Excellent service and support.', 3),
('Emily Johnson', 'Director', 'EduTech', 'Bisoft''s data analytics service has given us invaluable insight into our operations. Knowledgeable, responsive and reliable.', 4);

INSERT INTO pricing (name, price, period, description, features, cta_label, is_popular, sort_order) VALUES
('Website', 'KSh 15,000', 'starting from', 'Modern, responsive company websites with a CMS you control.', 'Responsive design
SEO optimisation
Content management system
Custom features
3 months free support', 'Start a website', 0, 1),
('Systems', 'KSh 20,000', 'per module', 'ERP, CRM and management systems built module by module.', 'School management
Hospital management
Property management
Custom ERP & CRM
Training & onboarding', 'Plan my system', 1, 2),
('Data & AI', 'KSh 30,000', 'starting from', 'Analytics pipelines, dashboards and predictive models.', 'Data cleaning & preparation
Custom dashboards
Predictive analytics
Automated reports
Quarterly insights review', 'Analyse my data', 0, 3);

INSERT INTO faqs (question, answer, sort_order) VALUES
('How long does a typical project take?', 'A company website usually takes 2–4 weeks. Management systems and analytics projects are delivered in phases, with the first working module typically live within 6–8 weeks.', 1),
('Do you work with clients outside Kenya?', 'Yes. With teams in Kenya and Virginia, we work with clients across Africa, the US and Europe, collaborating remotely with weekly demos.', 2),
('Who owns the source code?', 'You do. On final payment, full ownership of the source code and documentation is transferred to you.', 3),
('Do you offer support after launch?', 'Every project includes a free support window, after which you can choose a monthly maintenance plan with guaranteed response times.', 4),
('Can you integrate M-Pesa and other payments?', 'Absolutely — we regularly integrate M-Pesa (Daraja), card payments, bank APIs, SMS gateways and accounting tools.', 5);

INSERT INTO stats (label, value, suffix, sort_order) VALUES
('Projects shipped', 150, '+', 1),
('Happy clients', 100, '+', 2),
('Years of engineering', 10, '', 3),
('Uptime on managed systems', 99, '%', 4);

INSERT INTO pages (title, slug, body, meta_description) VALUES
('Privacy Policy', 'privacy-policy', '<p>We collect only the information you submit through our forms and use it solely to respond to your enquiry. We never sell your data. Contact us to access or delete any information we hold about you.</p>', 'How Bisoft Systems handles your data.'),
('Terms of Service', 'terms', '<p>By using this website you agree to these terms. Project-specific terms are set out in each signed proposal.</p>', 'Terms of using the Bisoft Systems website.');
