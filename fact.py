def fact_rec(n):
    def product(left, right):
        if left > right:
            return 1
        if left == right:
            return left
        middle = (left + right) // 2
        return product(left, middle) * product(middle + 1, right)

    return product(1, n)


def fact_it(n):
    result = 1
    for i in range(2, n + 1):
        result *= i
    return result


if __name__ == '__main__':
    from timeit import timeit

    for n in (100, 1000, 10000):
        print(n, timeit(lambda: fact_rec(n), number=10),
              timeit(lambda: fact_it(n), number=10))


# Замер timeit (10 вызовов, секунды; рекурсивный / итерационный):
# n=100: 0.000201 / 0.000066; n=1000: 0.002227 / 0.001821;
# n=10000: 0.039884 / 0.212470. На малых n быстрее цикл, на больших
# сбалансированное рекурсивное умножение выигрывает за счёт размера множителей.
