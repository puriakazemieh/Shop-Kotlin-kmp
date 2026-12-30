import unittest
from margin import contribution


class MarginTests(unittest.TestCase):
    def test_fee_tax_is_on_commission(self):
        self.assertEqual(contribution(1000, 0, 20, 10, 0, 0, "yes"), 780)

    def test_discount_and_refunds(self):
        self.assertEqual(contribution(1000, 10, 20, 10, 50, 10, "yes"), 341)
        self.assertEqual(contribution(1000, 10, 20, 10, 50, 10, "no"), 242)

    def test_loss_and_rounding(self):
        self.assertEqual(contribution(100, 0, 5, 0, 100, 4, "no"), -9)
        self.assertEqual(contribution(101, 50, 0, 0, 0, 0, "yes"), 51)

    def test_invalid(self):
        for value in ("NaN", "Infinity", "-1", "100.1"):
            with self.assertRaises(ValueError):
                contribution(10, 0, value, 0, 0, 0, "yes")
        with self.assertRaises(ValueError):
            contribution(0, 0, 0, 0, 0, 0, "no")
