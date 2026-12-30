"""Estimate contribution per order in tomans. Percentages are explicit inputs."""
import argparse
from decimal import Decimal as D, ROUND_HALF_UP


def contribution(price, discount, fee, fee_tax, refund, cost, fee_returned):
    rates = tuple(map(D, (discount, fee, fee_tax, refund)))
    if not all(r.is_finite() and 0 <= r <= 100 for r in rates):
        raise ValueError("Percentages must be finite and between 0 and 100")
    if price <= 0 or cost < 0 or fee_returned not in ("yes", "no"):
        raise ValueError("Expected a positive price, nonnegative cost and yes/no fee policy")
    discount, fee, fee_tax, refund = (r / 100 for r in rates)
    paid = D(price) * (1 - discount)
    retained = paid * (1 - refund)
    charged = retained if fee_returned == "yes" else paid
    return (retained - charged * fee * (1 + fee_tax) - cost).quantize(D(1), rounding=ROUND_HALF_UP)


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    for key in ("price", "cost"):
        parser.add_argument("--" + key, type=int, required=True)
    for key in ("discount", "fee", "fee-tax", "refund"):
        parser.add_argument("--" + key, required=True)
    parser.add_argument("--fee-returned", choices=("yes", "no"), required=True)
    args = parser.parse_args()
    try:
        result = contribution(**vars(args))
    except (ValueError, ArithmeticError) as exc:
        parser.error(str(exc))
    print(f"حاشیه مورد انتظار هر سفارش به تومان = {result:,}")
