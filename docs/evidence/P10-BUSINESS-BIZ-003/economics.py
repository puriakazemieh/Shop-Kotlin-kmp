"""Illustrative arithmetic only. Use consistent currency and one allocation period."""
from decimal import Decimal as D, ROUND_CEILING


def evaluate(*, price, fee, refund, support, build, signing, storage, renewal, fixed):
    if price <= 0 or min(fee, refund, support, build, signing, storage, renewal, fixed) < 0:
        raise ValueError("Check price and costs")
    if fee + refund >= 1:
        raise ValueError("No retained revenue")
    retained = D(1) - fee - refund
    variable = D(support + build + signing + storage + renewal)
    contribution = D(price) * retained - variable
    ceiling = lambda x: int(x.to_integral_value(rounding=ROUND_CEILING))
    return dict(contribution=contribution, margin=contribution / price,
                break_even=ceiling(D(fixed) / contribution) if contribution > 0 else None,
                minimum_price=ceiling(variable / retained))


if __name__ == "__main__":
    examples = [
        ("base", 690000, 50000, 0, 0, 0, 502000, 10),
        ("feature", 300000, 40000, 0, 0, 0, 200000, 25),
        ("bundle", 1250000, 100000, 0, 0, 0, 900000, 6),
        ("build", 2900000, 300000, 200000, 100000, 20000, 1700000, 3),
        ("loss", 100000, 90000, 0, 0, 0, -10000, None),
    ]
    for name, price, support, build, signing, storage, expected, units in examples:
        result = evaluate(price=price, fee=D(".20"), refund=D(0), support=support,
                          build=build, signing=signing, storage=storage, renewal=0, fixed=5000000)
        assert result["contribution"] == expected and result["break_even"] == units
        print(name, expected, f'{result["margin"]:.2%}', units, result["minimum_price"])
