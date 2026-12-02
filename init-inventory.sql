CREATE ROLE "inventory-service-db-un" LOGIN PASSWORD 'inventory-service-db-pw';
CREATE DATABASE "inventory-service-db" OWNER "inventory-service-db-un";
