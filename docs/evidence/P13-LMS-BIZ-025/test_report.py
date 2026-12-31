from pathlib import Path
from report import summarize

header = Path(__file__).with_name("pilot.csv").read_text()
a = "A,theme,8,2,1,0,0,100,yes"
b = "B,bridge,2,2,3,0,0,200,undecided"
result = summarize([header, a, b])
assert result["completion_pct"] == 40 and result["refund_pct"] is None
assert result["tickets"] == 4 and result["willingness"]["yes"] == 1
assert summarize([header, a, b, "C,client,1,0,2,4,1,300,no"])["refund_pct"] == 25
for rows in ([], [a], [a,a], [a,b+",extra"], [a,b.replace("2,2","2,3")],
             [a,b.replace("0,0","0,1")], [a,b.replace("200","-2")]):
    try:
        summarize([header, *rows])
    except ValueError:
        continue
    raise AssertionError("Invalid pilot accepted")
print("2 synthetic cohorts, 7 rejection cases OK")
