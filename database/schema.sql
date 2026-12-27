CREATE TABLE IF NOT EXISTS wb_users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  display_name VARCHAR(255) NOT NULL,
  first_name VARCHAR(100) NOT NULL DEFAULT '',
  last_name VARCHAR(100) NOT NULL DEFAULT '',
  email VARCHAR(254) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  password VARCHAR(255) NOT NULL DEFAULT '',
  UNIQUE KEY uq_wb_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS wb_budgets (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  currency VARCHAR(3) NOT NULL DEFAULT 'AED',
  display_currency VARCHAR(3) NULL DEFAULT NULL,
  revision BIGINT UNSIGNED NOT NULL DEFAULT 0,
  initialized TINYINT NOT NULL DEFAULT 0,
  CONSTRAINT fk_wb_budget_user FOREIGN KEY (user_id) REFERENCES wb_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS wb_categories (
  budget_id INT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  icon VARCHAR(32) NOT NULL,
  budget DECIMAL(16,2) NOT NULL,
  sort_order INT NOT NULL,
  PRIMARY KEY (budget_id, name),
  CONSTRAINT fk_wb_category_budget FOREIGN KEY (budget_id) REFERENCES wb_budgets(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS wb_transactions (
  budget_id INT UNSIGNED NOT NULL,
  id VARCHAR(128) NOT NULL,
  kind VARCHAR(10) NOT NULL,
  category VARCHAR(255) NOT NULL,
  description VARCHAR(255) NOT NULL,
  amount DECIMAL(16,2) NOT NULL,
  entry_date DATE NOT NULL,
  created_ms BIGINT NULL,
  recurring_id VARCHAR(128) NULL,
  recurring_month CHAR(7) NULL,
  PRIMARY KEY (budget_id, id),
  INDEX wb_tx_date (entry_date),
  CONSTRAINT fk_wb_transaction_budget FOREIGN KEY (budget_id) REFERENCES wb_budgets(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS wb_bills (
  budget_id INT UNSIGNED NOT NULL,
  id VARCHAR(128) NOT NULL,
  name VARCHAR(255) NOT NULL,
  amount DECIMAL(16,2) NOT NULL,
  category VARCHAR(255) NOT NULL,
  due_day INT NOT NULL,
  PRIMARY KEY (budget_id, id),
  CONSTRAINT fk_wb_bill_budget FOREIGN KEY (budget_id) REFERENCES wb_budgets(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS wb_goals (
  budget_id INT UNSIGNED NOT NULL,
  id VARCHAR(128) NOT NULL,
  name VARCHAR(255) NOT NULL,
  target DECIMAL(16,2) NOT NULL,
  saved DECIMAL(16,2) NOT NULL,
  PRIMARY KEY (budget_id, id),
  CONSTRAINT fk_wb_goal_budget FOREIGN KEY (budget_id) REFERENCES wb_budgets(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS wb_contributions (
  budget_id INT UNSIGNED NOT NULL,
  id VARCHAR(128) NOT NULL,
  goal_id VARCHAR(128) NOT NULL,
  amount DECIMAL(16,2) NOT NULL,
  entry_date DATE NOT NULL,
  created_ms BIGINT NULL,
  PRIMARY KEY (budget_id, id),
  CONSTRAINT fk_wb_contribution_goal FOREIGN KEY (budget_id, goal_id) REFERENCES wb_goals(budget_id, id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS wb_migrations (
  name VARCHAR(100) PRIMARY KEY,
  applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO wb_users (id, display_name) VALUES (1, 'Wes');
INSERT IGNORE INTO wb_budgets (id, user_id, name, currency, revision, initialized) VALUES (1, 1, 'Personal budget', 'AED', 0, 0);

