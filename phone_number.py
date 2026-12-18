from functools import wraps


def wrapper(f):
    @wraps(f)
    def fun(numbers):
        normalized = [number[-10:] for number in numbers]
        formatted = [f'+7 ({n[:3]}) {n[3:6]}-{n[6:8]}-{n[8:]}' for n in normalized]
        return f(formatted)
    return fun


@wrapper
def sort_phone(numbers):
    return sorted(numbers)


if __name__ == '__main__':
    numbers = [input() for _ in range(int(input()))]
    print(*sort_phone(numbers), sep='\n')

