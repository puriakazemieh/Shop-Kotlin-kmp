"""Check guest HTML captured for the synthetic sale fixture, without keeping cookies."""
import html
import re
import sys
from pathlib import Path


def verify(prefix, currency):
    for page in ('product', 'cart', 'home'):
        source = Path(prefix + '-' + page).read_text()
        body = re.sub(r'<(script|style)\b.*?</\1>', '', source, flags=re.S | re.I)
        text = ' '.join(html.unescape(re.sub('<[^>]+>', ' ', body)).split())
        required = ['QA-Carmilla-457', currency] + (['44.70'] if page == 'cart' else ['32.75', '22.35'])
        for term in required:
            if term not in text:
                raise ValueError(f'{page}: missing {term}')
        for claim in ['تومان', 'ارسال رایگان', 'ضمانت اصالت', '۷ روز بازگشت', '۲ تا ۳ روز', 'پشتیبانی ۲۴/۷']:
            if claim in text:
                raise ValueError(f'{page}: unexpected {claim}')
        print(page, currency, 'OK')


if __name__ == '__main__':
    verify(*sys.argv[1:])
