USE `xygbfpsg_phin-uzuri`;

-- Force the auto_increment past 9992 so explicit id insert works
ALTER TABLE loan_info AUTO_INCREMENT = 9990;

INSERT INTO loan_info (id, borrower, baccount, amount, balance, status, gl_code)
VALUES (9992, 999, 'LN-TEST-9992', 30000.00, 30000.00, '', '13006');

SELECT id, baccount, amount, balance, status FROM loan_info WHERE id = 9992;
