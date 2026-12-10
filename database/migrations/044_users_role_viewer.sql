-- 044: the Viewer role (the user, 2026-12-10): a non-admin user who sees the Dashboard, Preview, Production stock and Loaded.
-- The two admins whose "Admin of" was Viewer (user ids 14 and 15) become role 'viewer', and their entries leave admin_sides
-- ("Admin of" is now Planner / MH / Admin only).
-- Run in phpMyAdmin on the molding_daily_plan database BEFORE using the new code: without it the Viewer role cannot be saved.
ALTER TABLE users MODIFY role ENUM('admin','planner','scanner','mh','logistics','viewer') NOT NULL DEFAULT 'planner';
UPDATE users SET role = 'viewer' WHERE id IN (14, 15) AND role = 'admin';
UPDATE app_settings SET value = '8:planner,7:planner,6:planner' WHERE name = 'admin_sides' AND value = '8:planner,7:planner,6:planner,15:viewer,14:viewer';
