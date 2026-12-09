import re

with open("example.txt", "r", encoding="utf-8") as f:
    text = f.read()

words = re.findall(r"[A-Za-zА-Яа-яЁё]+", text)

if words:
    max_len = max(len(w) for w in words)
    seen = set()
    for w in words:
        if len(w) == max_len and w not in seen:
            seen.add(w)
            print(w)