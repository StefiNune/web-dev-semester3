n, m = map(int, input().split())
items = []
for _ in range(m):
    parts = input().rsplit(maxsplit=2)
    name = parts[0]
    weight = int(parts[1])
    cost = int(parts[2])
    items.append([name, weight, cost])

items.sort(key=lambda x: x[2] / x[1], reverse=True)

remaining = n
result = []
for name, weight, cost in items:
    if remaining <= 0:
        break
    if weight <= remaining:
        result.append((name, weight, cost))
        remaining -= weight
    else:
        fraction = remaining / weight
        result.append((name, round(remaining, 2), round(cost * fraction, 2)))
        remaining = 0

result.sort(key=lambda x: x[2], reverse=True)

for name, w, c in result:
    print(f"{name} {w} {c}")
