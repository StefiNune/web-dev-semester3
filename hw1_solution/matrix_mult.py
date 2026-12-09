def multiply_matrices(A, B, n):
    C = [[0] * n for _ in range(n)]
    for i in range(n):
        for j in range(n):
            for k in range(n):
                C[i][j] += A[i][k] * B[k][j]
    return C

n = int(input())
A = []
for _ in range(n):
    A.append(list(map(int, input().split())))
B = []
for _ in range(n):
    B.append(list(map(int, input().split())))

C = multiply_matrices(A, B, n)
for row in C:
    print(" ".join(map(str, row)))