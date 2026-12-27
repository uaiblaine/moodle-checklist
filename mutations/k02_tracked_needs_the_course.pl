my $old = <<'OLD';
        if (!$course) {
            return false;
        }
        $completion
OLD
chop $old;
my $new = <<'NEW';
        if (!$course) {
            $course = get_course($courseid);
        }
        $completion
NEW
chop $new;
s/\Q$old\E/$new/ or die "K02 did not match";
