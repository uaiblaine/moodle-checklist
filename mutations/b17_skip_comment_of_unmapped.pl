my $old = <<'OLD';
        if (!$data->userid) {
            return;
        }
        if ($data->commentby > 0) {
OLD
chop $old;
my $new = <<'NEW';
        if ($data->commentby > 0) {
NEW
chop $new;
s/\Q$old\E/$new/ or die "B17 did not match";
