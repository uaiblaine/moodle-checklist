my $old = <<'OLD';
        return $item->is_checked($this->teachers_mark());
OLD
chop $old;
my $new = <<'NEW';
        return $item->is_checked(false);
NEW
chop $new;
s/\Q$old\E/$new/ or die "S02 did not match";
