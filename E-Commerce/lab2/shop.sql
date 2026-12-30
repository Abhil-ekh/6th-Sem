DROP DATABASE IF EXISTS shop;
CREATE DATABASE shop;
USE shop;

CREATE TABLE users(
  id INT AUTO_INCREMENT PRIMARY KEY,
  NAME VARCHAR(50),
  email VARCHAR(50) UNIQUE,
  PASSWORD VARCHAR(255));

CREATE TABLE orders(
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  product VARCHAR(50),
  price INT,
  FOREIGN KEY (user_id) REFERENCES users(id));

CREATE USER IF NOT EXISTS 'Abhilekh'@'localhost' IDENTIFIED BY 'asdf';
GRANT ALL ON shop.* TO 'Abhilekh'@'localhost';
