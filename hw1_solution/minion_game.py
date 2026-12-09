s = input().strip()
vowels = set("AEIOU")

kevin_score = 0
stuart_score = 0
n = len(s)

for i, ch in enumerate(s):
    if ch in vowels:
        kevin_score += n - i
    else:
        stuart_score += n - i

if kevin_score > stuart_score:
    print(f"Кевин {kevin_score}")
elif stuart_score > kevin_score:
    print(f"Стюарт {stuart_score}")
else:
    print("Ничья")