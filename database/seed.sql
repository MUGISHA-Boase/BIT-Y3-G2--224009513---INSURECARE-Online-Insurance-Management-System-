-- Starter insurance catalogue only; no default users or credentials are created.
INSERT IGNORE INTO insurance_products
    (product_name, description, coverage_limit, base_premium, duration_months, status)
VALUES
    ('Motor Insurance', 'Protection for specified vehicle-related risks.', 50000000, 45000, 12, 'active'),
    ('Health Insurance', 'Support for eligible healthcare and hospital expenses.', 25000000, 35000, 12, 'active'),
    ('Life Insurance', 'Financial protection for your family for a 12-month term.', 100000000, 50000, 12, 'active'),
    ('Property Insurance', 'Protection for insured property against covered risks.', 75000000, 60000, 12, 'active'),
    ('Travel Insurance', 'Protection for eligible incidents during a trip.', 10000000, 20000, 3, 'active'),
    ('Business Insurance', 'Coverage options for specified business risks.', 150000000, 80000, 12, 'active'),
    ('Personal Accident Insurance', 'Financial support for specified accidental injuries.', 30000000, 30000, 12, 'active'),
    ('Fire Insurance', 'Protection against specified fire-related property losses.', 100000000, 80000, 12, 'active');
