-- AL-NASRI Safe Migration 003
-- Adds avatar_path to admins and default appearance settings to website_settings.

ALTER TABLE admins
    ADD COLUMN IF NOT EXISTS avatar_path VARCHAR(255) NULL DEFAULT NULL AFTER full_name;

INSERT IGNORE INTO website_settings (setting_key, setting_value) VALUES
('logo_path', ''),
('logo_width', '56'),
('logo_height', '56'),
('show_logo_registration', '1'),
('show_logo_admin_login', '1'),
('reg_bg_image', ''),
('reg_bg_color', '#F0EEFF'),
('reg_bg_position', 'center center'),
('reg_bg_size', 'cover'),
('reg_bg_overlay', '0.00'),
('login_bg_image', ''),
('login_bg_color', '#F0EEFF'),
('login_bg_position', 'center center'),
('login_bg_size', 'cover'),
('login_bg_overlay', '0.00'),
('primary_color', '#673AB7'),
('secondary_color', '#452080'),
('button_color', '#673AB7'),
('text_color', '#252238'),
('accent_color', '#F0EEFF');
