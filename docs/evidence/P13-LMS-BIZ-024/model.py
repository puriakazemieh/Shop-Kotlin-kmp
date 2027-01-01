"""Run from the KMP root. Experimental assumptions, tomans per order."""
import csv
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parents[3]))
from tools.zhaket.margin import contribution

writer = csv.writer(sys.stdout, lineterminator="\n")
writer.writerow(["host","price","students","GB","hours","discount_pct","fee_pct","refund_pct","storage_cost","support_cost","delivery_cost","contribution"])
for host, price, delivery in [("theme",1490000,150000),("bridge",1390000,150000),("client",3490000,1200000)]:
    for users, gb, hours, discount, fee, refund in [(30,5,1,0,20,3),(150,30,3,15,25,5),(600,120,9,40,35,10)]:
        storage = gb * 6 * 1000
        support = hours * 150000
        margin = contribution(price,discount,fee,10,refund,storage+support+delivery,"no")
        writer.writerow([host,price,users,gb,hours,discount,fee,refund,storage,support,delivery,margin])
