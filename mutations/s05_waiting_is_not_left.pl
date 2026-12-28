my $old = <<'OLD';
        return !$this->is_done($item) && !$this->is_waiting($item);
OLD
chop $old;
my $new = <<'NEW';
        return !$this->is_done($item);
NEW
chop $new;
s/\Q$old\E/$new/ or die "S05 did not match";
