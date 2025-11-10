#include <iostream.h>
using namespace std;

struct Point {
    long long x, y;
};

// Compute squared distance
long long distSq(const Point &a, const Point &b) {
    long long dx = a.x - b.x;
    long long dy = a.y - b.y;
    return dx * dx + dy * dy;
}

// Brute-force for small subsets
long long bruteForce(vector<Point> &pts, int l, int r) {
    long long minDist = LLONG_MAX;
    for (int i = l; i < r; ++i)
        for (int j = i + 1; j <= r; ++j)
            minDist = min(minDist, distSq(pts[i], pts[j]));
    return minDist;
}

// Check strip (points near middle line)
long long stripClosest(vector<Point> &strip, long long d) {
    sort(strip.begin(), strip.end(), [](const Point &a, const Point &b) {
        return a.y < b.y;
    });
    long long minDist = d;
    for (size_t i = 0; i < strip.size(); ++i)
        for (size_t j = i + 1; j < strip.size() && (strip[j].y - strip[i].y)*(strip[j].y - strip[i].y) < minDist; ++j)
            minDist = min(minDist, distSq(strip[i], strip[j]));
    return minDist;
}

// Recursive function
long long closestUtil(vector<Point> &pts, int l, int r) {
    if (r - l <= 3)
        return bruteForce(pts, l, r);

    int mid = (l + r) / 2;
    Point midPoint = pts[mid];

    long long dl = closestUtil(pts, l, mid);
    long long dr = closestUtil(pts, mid + 1, r);
    long long d = min(dl, dr);

    vector<Point> strip;
    for (int i = l; i <= r; ++i)
        if ((pts[i].x - midPoint.x) * (pts[i].x - midPoint.x) < d)
            strip.push_back(pts[i]);

    return min(d, stripClosest(strip, d));
}

// Main function
long long closestPair(vector<int> &x, vector<int> &y) {
    int n = x.size();
    vector<Point> pts(n);
    for (int i = 0; i < n; ++i)
        pts[i] = {x[i], y[i]};

    sort(pts.begin(), pts.end(), [](const Point &a, const Point &b) {
        return a.x < b.x;
    });

    return closestUtil(pts, 0, n - 1);
}

int main() {
    vector<int> x = {0, 1, 2};
    vector<int> y = {0, 1, 4};
    cout << closestPair(x, y) << endl;  // Output: 2
    return 0;
}
