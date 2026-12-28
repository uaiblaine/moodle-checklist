my $old = <<'OLD';
        if ($item->is_heading() || !$this->is_left($item)) {
            return '';
OLD
chop $old;
my $new = <<'NEW';
        if ($item->is_heading()) {
            return '';
NEW
chop $new;
s/\Q$old\E/$new/ or die "S35 did not match";
