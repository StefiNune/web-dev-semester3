n = int(input())
passengers = []
for _ in range(n):
    a, b = map(int, input().split())
    passengers.append((a, b))
T = int(input())

count = 0
for a, b in passengers:
    if a <= T <= b:
        count += 1
print(count)