def compute_average_scores(scores):
    return tuple(sum(student) / len(student) for student in zip(*scores))


if __name__ == '__main__':
    n, x = map(int, input().split())
    scores = [tuple(map(float, input().split())) for _ in range(x)]
    for average in compute_average_scores(scores):
        print(f'{average:.1f}')

