def process_list(arr):
    return [i ** 2 if i % 2 == 0 else i ** 3 for i in arr]


def process_list_gen(arr):
    for i in arr:
        yield i ** 2 if i % 2 == 0 else i ** 3


if __name__ == '__main__':
    from timeit import timeit

    arr = list(range(1000))
    print(timeit(lambda: process_list(arr), number=1000))
    print(timeit(lambda: list(process_list_gen(arr)), number=1000))


# timeit, 1000 вызовов для списка из 1000 элементов:
# list comprehension — 0.0532 с; generator с преобразованием в list — 0.0607 с.
# При полной обработке быстрее list comprehension; генератор выдаёт элементы лениво.
