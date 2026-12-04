-- 040: two new user roles, MH (Material Handler) and Logistics (the user, 2026-12-04). Already run by the user on 2026-12-04.
-- Only ADDS the values: no row changes. 'scanner' stays (the existing scanner account is linked to another system; do not touch it).
-- Run in phpMyAdmin on the molding_daily_plan database BEFORE using the new roles in Settings -> Users.
ALTER TABLE users MODIFY role ENUM('admin','planner','scanner','mh','logistics') NOT NULL DEFAULT 'planner';
