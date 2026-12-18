from functools import wraps


def person_lister(f):
    @wraps(f)
    def inner(people):
        return [f(person) for person in sorted(people, key=lambda person: int(person[2]))]
    return inner


@person_lister
def name_format(person):
    return ('Mr. ' if person[3] == 'M' else 'Ms. ') + person[0] + ' ' + person[1]


if __name__ == '__main__':
    people = [input().split() for _ in range(int(input()))]
    print(*name_format(people), sep='\n')

